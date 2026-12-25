<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\MutasiStok;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_bahan' => ['required', 'string', 'max:120', 'unique:BAHAN_BAKU,nama_bahan'],
            'satuan' => ['required', 'string', 'max:30'],
            'stok_saat_ini' => ['required', 'numeric', 'min:0', 'max:999999999.999'],
            'batas_minimum' => ['required', 'numeric', 'min:0', 'max:999999999.999'],
        ]);
        DB::transaction(function () use ($data) {
            $ingredient = BahanBaku::create($data);
            if ((float) $ingredient->stok_saat_ini > 0) {
                MutasiStok::create([
                    'id_bahan' => $ingredient->id_bahan,
                    'id_pengguna' => auth()->id(),
                    'jenis_mutasi' => 'MASUK',
                    'jumlah' => $ingredient->stok_saat_ini,
                    'catatan' => 'Stok awal',
                    'tanggal_mutasi' => now(),
                ]);
            }
        });

        return back()->with('success', 'Bahan baku berhasil ditambahkan.');
    }

    public function update(Request $request, BahanBaku $bahan): RedirectResponse
    {
        $data = $request->validate([
            'nama_bahan' => ['required', 'string', 'max:120', 'unique:BAHAN_BAKU,nama_bahan,'.$bahan->id_bahan.',id_bahan'],
            'satuan' => ['required', 'string', 'max:30'],
            'batas_minimum' => ['required', 'numeric', 'min:0', 'max:999999999.999'],
        ]);
        $bahan->update($data);

        return back()->with('success', 'Bahan baku berhasil diperbarui.');
    }

    public function delete(BahanBaku $bahan): RedirectResponse
    {
        if ($bahan->mutasi()->exists() || (float) $bahan->stok_saat_ini > 0) {
            return back()->withErrors(['bahan' => 'Bahan dengan stok atau riwayat mutasi tidak dapat dihapus.']);
        }
        $bahan->delete();

        return back()->with('success', 'Bahan baku berhasil dihapus.');
    }

    public function mutation(Request $request, BahanBaku $bahan): RedirectResponse
    {
        $data = $request->validate([
            'jenis_mutasi' => ['required', 'in:MASUK,KELUAR,PENYESUAIAN'],
            'jumlah' => ['required', 'numeric', 'min:0.001', 'max:999999999.999'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($bahan, $data) {
            $locked = BahanBaku::whereKey($bahan->getKey())->lockForUpdate()->firstOrFail();
            $quantity = (float) $data['jumlah'];
            $current = (float) $locked->stok_saat_ini;

            $newStock = match ($data['jenis_mutasi']) {
                'MASUK' => $current + $quantity,
                'KELUAR' => $current - $quantity,
                'PENYESUAIAN' => $quantity,
            };

            if ($newStock < 0) {
                throw ValidationException::withMessages(['jumlah' => 'Stok tidak boleh menjadi negatif.']);
            }
            if ($newStock > 999999999.999) {
                throw ValidationException::withMessages(['jumlah' => 'Jumlah stok melebihi batas penyimpanan.']);
            }

            $locked->update(['stok_saat_ini' => number_format($newStock, 3, '.', '')]);
            MutasiStok::create([
                'id_bahan' => $locked->id_bahan,
                'id_pengguna' => auth()->id(),
                'jenis_mutasi' => $data['jenis_mutasi'],
                'jumlah' => number_format($quantity, 3, '.', ''),
                'catatan' => $data['catatan'] ?? null,
                'tanggal_mutasi' => now(),
            ]);
        });

        return back()->with('success', 'Mutasi stok berhasil dicatat.');
    }
}
