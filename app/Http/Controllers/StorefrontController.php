<?php

namespace App\Http\Controllers;

use App\Models\DetailPesananOnsite;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\PesananOnsite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function index(Request $request): View
    {
        $menus = Menu::with('kategori')
            ->when($request->filled('q'), fn ($query) => $query->where('nama_menu', 'like', '%'.$request->string('q').'%'))
            ->when($request->filled('kategori'), fn ($query) => $query->where('id_kategori', $request->integer('kategori')))
            ->orderBy('nama_menu')
            ->get();

        return view('storefront.index', [
            'menus' => $menus,
            'categories' => KategoriMenu::orderBy('nama_kategori')->get(),
            'selectedCategory' => $request->integer('kategori'),
            'search' => $request->string('q')->toString(),
        ]);
    }

    public function show(Menu $menu): View
    {
        $menu->load('kategori');

        return view('storefront.show', compact('menu'));
    }

    public function order(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_pelanggan' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id_menu' => ['required', 'integer', 'distinct'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:30'],
            'items.*.catatan_pesanan' => ['nullable', 'string', 'max:500'],
        ]);

        $order = DB::transaction(function () use ($data) {
            $menuIds = collect($data['items'])->pluck('id_menu')->map(fn ($id) => (int) $id)->unique()->sort()->values();
            $menus = Menu::whereIn('id_menu', $menuIds)->orderBy('id_menu')->lockForUpdate()->get()->keyBy('id_menu');
            $totalCents = 0;

            foreach ($data['items'] as $item) {
                $menu = $menus->get((int) $item['id_menu']);
                if (! $menu || $menu->status_ketersediaan !== 'AVAILABLE') {
                    throw ValidationException::withMessages(['items' => 'Salah satu menu tidak tersedia. Perbarui keranjang Anda.']);
                }
                $totalCents += (int) round((float) $menu->harga * 100) * (int) $item['jumlah'];
            }
            if ($totalCents > 999999999999) {
                throw ValidationException::withMessages(['items' => 'Total pesanan melebihi batas transaksi yang didukung.']);
            }

            $order = PesananOnsite::create([
                'referensi' => 'DINE-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
                'nama_pelanggan' => $data['nama_pelanggan'] ?? null,
                'total_pesanan' => number_format($totalCents / 100, 2, '.', ''),
            ]);

            foreach ($data['items'] as $item) {
                $menu = $menus->get((int) $item['id_menu']);
                DetailPesananOnsite::create([
                    'id_pesanan_onsite' => $order->id_pesanan_onsite,
                    'id_menu' => $menu->id_menu,
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $menu->harga,
                    'catatan_pesanan' => $item['catatan_pesanan'] ?? null,
                ]);
            }

            return $order;
        });

        return redirect()->route('orders.confirmation', $order->referensi);
    }

    public function confirmation(string $reference): View
    {
        $order = PesananOnsite::with('detail.menu')->where('referensi', $reference)->firstOrFail();

        return view('storefront.confirmation', compact('order'));
    }
}
