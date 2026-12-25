<?php

namespace App\Http\Controllers;

use App\Models\KategoriMenu;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate(['nama_kategori' => ['required', 'string', 'max:100', 'unique:KATEGORI_MENU,nama_kategori']]);
        KategoriMenu::create($data);

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, KategoriMenu $kategori): RedirectResponse
    {
        $data = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100', Rule::unique('KATEGORI_MENU', 'nama_kategori')->ignore($kategori->id_kategori, 'id_kategori')],
        ]);
        $kategori->update($data);

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function deleteCategory(KategoriMenu $kategori): RedirectResponse
    {
        if ($kategori->menu()->exists()) {
            return back()->withErrors(['kategori' => 'Kategori masih digunakan oleh menu.']);
        }
        $kategori->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_kategori' => ['required', 'exists:KATEGORI_MENU,id_kategori'],
            'nama_menu' => ['required', 'string', 'max:150'],
            'harga' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'status_ketersediaan' => ['required', Rule::in(['AVAILABLE', 'UNAVAILABLE'])],
        ]);
        Menu::create($data);

        return back()->with('success', 'Menu berhasil ditambahkan.');
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $data = $request->validate([
            'id_kategori' => ['required', 'exists:KATEGORI_MENU,id_kategori'],
            'nama_menu' => ['required', 'string', 'max:150'],
            'harga' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'status_ketersediaan' => ['required', Rule::in(['AVAILABLE', 'UNAVAILABLE'])],
        ]);
        $menu->update($data);

        return back()->with('success', 'Menu berhasil diperbarui.');
    }

    public function delete(Menu $menu): RedirectResponse
    {
        if ($menu->detailTransaksi()->exists() || $menu->detailPesananOnsite()->exists()) {
            return back()->withErrors(['menu' => 'Menu yang pernah dipesan tidak dapat dihapus. Ubah status ketersediaan menjadi tidak tersedia.']);
        }
        $menu->delete();

        return back()->with('success', 'Menu berhasil dihapus.');
    }
}
