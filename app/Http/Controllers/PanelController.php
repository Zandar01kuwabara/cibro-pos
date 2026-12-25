<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\MutasiStok;
use App\Models\Pengguna;
use App\Models\PesananOnsite;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PanelController extends Controller
{
    public function dashboard(): View
    {
        $today = today();

        return view('panel.dashboard', [
            'revenue' => Transaksi::whereDate('waktu_transaksi', $today)->where('status_transaksi', 'SELESAI')->sum('total_pembayaran'),
            'transactionCount' => Transaksi::whereDate('waktu_transaksi', $today)->where('status_transaksi', 'SELESAI')->count(),
            'menuCount' => Menu::count(),
            'lowStock' => BahanBaku::whereColumn('stok_saat_ini', '<=', 'batas_minimum')->orderBy('nama_bahan')->get(),
            'bestSellers' => DB::table('DETAIL_TRANSAKSI')
                ->join('MENU', 'DETAIL_TRANSAKSI.id_menu', '=', 'MENU.id_menu')
                ->join('TRANSAKSI', 'DETAIL_TRANSAKSI.id_transaksi', '=', 'TRANSAKSI.id_transaksi')
                ->where('TRANSAKSI.status_transaksi', 'SELESAI')
                ->select('MENU.nama_menu', DB::raw('SUM(DETAIL_TRANSAKSI.jumlah) as terjual'))
                ->groupBy('MENU.id_menu', 'MENU.nama_menu')->orderByDesc('terjual')->limit(5)->get(),
            'recentTransactions' => Transaksi::with('kasir')->latest('waktu_transaksi')->limit(8)->get(),
        ]);
    }

    public function pos(): View
    {
        return view('panel.pos', [
            'menus' => Menu::with('kategori')->where('status_ketersediaan', 'AVAILABLE')->orderBy('nama_menu')->get(),
            'orders' => PesananOnsite::with('detail.menu')->whereIn('status_pesanan', ['MENUNGGU_KASIR', 'DIPROSES'])->orderBy('waktu_pesanan')->get(),
        ]);
    }

    public function menu(): View
    {
        return view('panel.menu', [
            'menus' => Menu::with('kategori')->orderBy('nama_menu')->get(),
            'categories' => KategoriMenu::orderBy('nama_kategori')->get(),
        ]);
    }

    public function transactions(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => array_merge(['nullable', 'date'], $request->filled('from') ? ['after_or_equal:from'] : []),
        ]);

        $transactions = Transaksi::with(['kasir', 'adminKoreksi', 'detail.menu'])
            ->when($validated['from'] ?? null, fn ($query, $from) => $query->whereDate('waktu_transaksi', '>=', $from))
            ->when($validated['to'] ?? null, fn ($query, $to) => $query->whereDate('waktu_transaksi', '<=', $to))
            ->latest('waktu_transaksi')->paginate(20)->withQueryString();

        return view('panel.transactions', compact('transactions'));
    }

    public function inventory(): View
    {
        return view('panel.inventory', [
            'ingredients' => BahanBaku::orderBy('nama_bahan')->get(),
            'mutations' => MutasiStok::with(['bahan', 'pengguna'])->latest('tanggal_mutasi')->limit(30)->get(),
        ]);
    }

    public function reports(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => array_merge(['nullable', 'date'], $request->filled('from') ? ['after_or_equal:from'] : []),
        ]);
        $from = isset($validated['from'])
            ? Carbon::parse($validated['from'])->startOfDay()
            : (isset($validated['to']) ? Carbon::parse($validated['to'])->startOfMonth() : now()->startOfMonth());
        $to = isset($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : now()->endOfDay();
        $transactions = Transaksi::query()->whereBetween('waktu_transaksi', [$from, $to]);

        return view('panel.reports', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'transactionCount' => (clone $transactions)->where('status_transaksi', 'SELESAI')->count(),
            'revenue' => (clone $transactions)->where('status_transaksi', 'SELESAI')->sum('total_pembayaran'),
            'cancelledCount' => (clone $transactions)->where('status_transaksi', 'DIBATALKAN')->count(),
            'bestSellers' => DB::table('DETAIL_TRANSAKSI')
                ->join('MENU', 'DETAIL_TRANSAKSI.id_menu', '=', 'MENU.id_menu')
                ->join('TRANSAKSI', 'DETAIL_TRANSAKSI.id_transaksi', '=', 'TRANSAKSI.id_transaksi')
                ->where('TRANSAKSI.status_transaksi', 'SELESAI')
                ->whereBetween('TRANSAKSI.waktu_transaksi', [$from, $to])
                ->select('MENU.nama_menu', DB::raw('SUM(DETAIL_TRANSAKSI.jumlah) as terjual'), DB::raw('SUM(DETAIL_TRANSAKSI.jumlah * DETAIL_TRANSAKSI.harga_satuan) as pendapatan'))
                ->groupBy('MENU.id_menu', 'MENU.nama_menu')->orderByDesc('terjual')->get(),
            'lowStock' => BahanBaku::whereColumn('stok_saat_ini', '<=', 'batas_minimum')->orderBy('nama_bahan')->get(),
            'daily' => (clone $transactions)->where('status_transaksi', 'SELESAI')
                ->selectRaw('date(waktu_transaksi) as tanggal, count(*) as jumlah, sum(total_pembayaran) as pendapatan')
                ->groupByRaw('date(waktu_transaksi)')->orderBy('tanggal')->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => array_merge(['nullable', 'date'], $request->filled('from') ? ['after_or_equal:from'] : []),
        ]);
        $from = isset($validated['from'])
            ? Carbon::parse($validated['from'])->startOfDay()
            : (isset($validated['to']) ? Carbon::parse($validated['to'])->startOfMonth() : now()->startOfMonth());
        $to = isset($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : now()->endOfDay();
        $transactions = Transaksi::with('kasir')->whereBetween('waktu_transaksi', [$from, $to])->orderBy('waktu_transaksi')->get();

        return response()->streamDownload(function () use ($transactions) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Nomor transaksi', 'Waktu transaksi', 'Kasir', 'Status', 'Metode', 'Total', 'Uang diterima', 'Kembalian']);
            foreach ($transactions as $transaction) {
                fputcsv($output, [
                    $transaction->nomor_transaksi,
                    $transaction->waktu_transaksi->format('Y-m-d H:i:s'),
                    $transaction->kasir->nama_pengguna,
                    $transaction->status_transaksi,
                    $transaction->metode_pembayaran,
                    $transaction->total_pembayaran,
                    $transaction->uang_diterima,
                    $transaction->kembalian,
                ]);
            }
            fclose($output);
        }, "cibro-sales-{$from->toDateString()}-{$to->toDateString()}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function users(): View
    {
        return view('panel.users', ['users' => Pengguna::orderBy('nama_pengguna')->get()]);
    }

    public function onsiteOrders(): View
    {
        return view('panel.onsite', [
            'orders' => PesananOnsite::with('detail.menu')->latest('waktu_pesanan')->paginate(20),
        ]);
    }

    public function receipt(Transaksi $transaksi): View
    {
        $transaksi->load(['kasir', 'detail.menu']);

        return view('panel.receipt', compact('transaksi'));
    }

    public function transactionTicket(Transaksi $transaksi): View
    {
        $transaksi->load('detail.menu');

        return view('panel.kitchen-ticket', [
            'reference' => $transaksi->nomor_transaksi,
            'placedAt' => $transaksi->waktu_transaksi,
            'lines' => $transaksi->detail,
            'guest' => null,
        ]);
    }

    public function onsiteTicket(PesananOnsite $pesanan): View
    {
        $pesanan->load('detail.menu');

        return view('panel.kitchen-ticket', [
            'reference' => $pesanan->referensi,
            'placedAt' => $pesanan->waktu_pesanan,
            'lines' => $pesanan->detail,
            'guest' => $pesanan->nama_pelanggan,
        ]);
    }
}
