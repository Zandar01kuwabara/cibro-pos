<?php

namespace App\Http\Controllers;

use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\PesananOnsite;
use App\Models\Transaksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'uang_diterima' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id_menu' => ['required', 'integer', 'distinct'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:100'],
            'items.*.catatan_pesanan' => ['nullable', 'string', 'max:500'],
        ]);
        $transaction = $this->createSale($data['items'], (float) $data['uang_diterima']);

        return redirect()->route('panel.receipt', $transaction);
    }

    public function fulfillOnsite(Request $request, PesananOnsite $pesanan): RedirectResponse
    {
        $data = $request->validate(['uang_diterima' => ['required', 'numeric', 'min:0', 'max:9999999999.99']]);

        $transaction = DB::transaction(function () use ($pesanan, $data) {
            $order = PesananOnsite::whereKey($pesanan->getKey())->lockForUpdate()->firstOrFail();
            if ($order->status_pesanan !== 'MENUNGGU_KASIR') {
                throw ValidationException::withMessages(['pesanan' => 'Pesanan ini sudah diproses atau tidak lagi tersedia.']);
            }
            $order->load('detail');
            $items = $order->detail->map(fn ($detail) => [
                'id_menu' => $detail->id_menu,
                'jumlah' => $detail->jumlah,
                'catatan_pesanan' => $detail->catatan_pesanan,
            ])->all();

            $transaction = $this->createSale($items, (float) $data['uang_diterima']);
            $order->update(['status_pesanan' => 'SELESAI']);

            return $transaction;
        });

        return redirect()->route('panel.receipt', $transaction);
    }

    private function createSale(array $items, float $cashReceived): Transaksi
    {
        return DB::transaction(function () use ($items, $cashReceived) {
            $menuIds = collect($items)->pluck('id_menu')->map(fn ($id) => (int) $id)->unique()->sort()->values();
            $menus = Menu::whereIn('id_menu', $menuIds)->orderBy('id_menu')->lockForUpdate()->get()->keyBy('id_menu');
            $totalCents = 0;

            foreach ($items as $item) {
                $menu = $menus->get((int) $item['id_menu']);
                if (! $menu || $menu->status_ketersediaan !== 'AVAILABLE') {
                    throw ValidationException::withMessages(['items' => 'Salah satu menu tidak tersedia. Perbarui pesanan sebelum checkout.']);
                }
                $totalCents += (int) round((float) $menu->harga * 100) * (int) $item['jumlah'];
            }

            if ($totalCents > 999999999999) {
                throw ValidationException::withMessages(['items' => 'Total transaksi melebihi batas yang didukung.']);
            }

            $receivedCents = (int) round($cashReceived * 100);
            if ($receivedCents < $totalCents) {
                throw ValidationException::withMessages(['uang_diterima' => 'Uang diterima harus minimal sebesar total pembayaran.']);
            }

            $transaction = Transaksi::create([
                'id_kasir' => auth()->id(),
                'nomor_transaksi' => 'CB-'.now()->format('ymdHis').'-'.Str::upper(Str::random(4)),
                'waktu_transaksi' => now(),
                'total_pembayaran' => number_format($totalCents / 100, 2, '.', ''),
                'uang_diterima' => number_format($receivedCents / 100, 2, '.', ''),
                'kembalian' => number_format(($receivedCents - $totalCents) / 100, 2, '.', ''),
                'metode_pembayaran' => 'TUNAI',
            ]);

            foreach ($items as $item) {
                $menu = $menus->get((int) $item['id_menu']);
                DetailTransaksi::create([
                    'id_transaksi' => $transaction->id_transaksi,
                    'id_menu' => $menu->id_menu,
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $menu->harga,
                    'catatan_pesanan' => $item['catatan_pesanan'] ?? null,
                ]);
            }

            return $transaction;
        });
    }

    public function correct(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:adjust,cancel'],
            'alasan_koreksi' => ['required', 'string', 'min:5', 'max:1000'],
            'uang_diterima' => ['required_if:action,adjust', 'nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'items' => ['required_if:action,adjust', 'array', 'min:1'],
            'items.*.id_detail_transaksi' => ['required', 'integer', 'distinct'],
            'items.*.jumlah' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        DB::transaction(function () use ($transaksi, $data) {
            $locked = Transaksi::whereKey($transaksi->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->status_transaksi === 'DIBATALKAN') {
                throw ValidationException::withMessages(['alasan_koreksi' => 'Transaksi ini sudah dibatalkan.']);
            }

            if ($data['action'] === 'adjust') {
                $existingDetails = DetailTransaksi::where('id_transaksi', $locked->id_transaksi)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_detail_transaksi');
                $submittedDetails = collect($data['items'])->keyBy('id_detail_transaksi');

                if ($submittedDetails->keys()->sort()->values()->all() !== $existingDetails->keys()->sort()->values()->all()) {
                    throw ValidationException::withMessages(['items' => 'Baris detail transaksi tidak sesuai. Muat ulang halaman sebelum mengoreksi.']);
                }

                $totalCents = 0;
                foreach ($submittedDetails as $detailId => $item) {
                    $detail = $existingDetails->get($detailId);
                    if (! $detail) {
                        throw ValidationException::withMessages(['items' => 'Detail transaksi tidak ditemukan.']);
                    }

                    $quantity = (int) $item['jumlah'];
                    if ($quantity === 0) {
                        $detail->delete();

                        continue;
                    }
                    $detail->update(['jumlah' => $quantity]);
                    $totalCents += (int) round((float) $detail->harga_satuan * 100) * $quantity;
                }

                if ($totalCents < 1) {
                    throw ValidationException::withMessages(['items' => 'Transaksi koreksi harus menyisakan minimal satu item.']);
                }
                if ($totalCents > 999999999999) {
                    throw ValidationException::withMessages(['items' => 'Total koreksi melebihi batas transaksi yang didukung.']);
                }

                $receivedCents = (int) round((float) $data['uang_diterima'] * 100);
                if ($receivedCents < $totalCents) {
                    throw ValidationException::withMessages(['uang_diterima' => 'Uang diterima harus minimal sebesar total pembayaran baru.']);
                }

                $locked->update([
                    'total_pembayaran' => number_format($totalCents / 100, 2, '.', ''),
                    'uang_diterima' => number_format($receivedCents / 100, 2, '.', ''),
                    'kembalian' => number_format(($receivedCents - $totalCents) / 100, 2, '.', ''),
                ]);
            } else {
                $locked->status_transaksi = 'DIBATALKAN';
            }

            $locked->update([
                'id_admin_koreksi' => auth()->id(),
                'alasan_koreksi' => $data['alasan_koreksi'],
                'waktu_koreksi' => now(),
            ]);
        });

        return back()->with('success', $data['action'] === 'cancel'
            ? 'Transaksi dibatalkan dan alasan koreksi telah dicatat.'
            : 'Transaksi diperbarui dan koreksi telah dicatat.');
    }
}
