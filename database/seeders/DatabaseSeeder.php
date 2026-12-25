<?php

namespace Database\Seeders;

use App\Models\BahanBaku;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\MutasiStok;
use App\Models\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Pengguna::firstOrCreate(
            ['username' => 'admin'],
            [
                'nama_pengguna' => 'Admin Cibro',
                'password_hash' => Hash::make(env('CIBRO_ADMIN_PASSWORD', 'CibroAdmin!2026')),
                'role' => 'ADMIN',
                'status_akun' => true,
            ],
        );
        Pengguna::firstOrCreate(
            ['username' => 'kasir'],
            [
                'nama_pengguna' => 'Kasir Cibro',
                'password_hash' => Hash::make(env('CIBRO_CASHIER_PASSWORD', 'CibroKasir!2026')),
                'role' => 'KASIR',
                'status_akun' => true,
            ],
        );

        $categoryNames = ['Coffee', 'Non-Coffee', 'Pastry'];
        $categories = [];
        foreach ($categoryNames as $name) {
            $categories[$name] = KategoriMenu::firstOrCreate(['nama_kategori' => $name]);
        }

        foreach ([
            ['Aren Latte', 'Coffee', 28000],
            ['Spanish Latte', 'Coffee', 30000],
            ['Cappuccino', 'Coffee', 28000],
            ['Caramel Macchiato', 'Coffee', 32000],
            ['Matcha Latte', 'Non-Coffee', 30000],
            ['Pastry', 'Pastry', 22000],
        ] as [$name, $category, $price]) {
            Menu::firstOrCreate(
                ['nama_menu' => $name],
                [
                    'id_kategori' => $categories[$category]->id_kategori,
                    'harga' => $price,
                    'status_ketersediaan' => 'AVAILABLE',
                ],
            );
        }

        foreach ([
            ['Biji kopi arabika', 'gram', 5000, 1000],
            ['Susu segar', 'ml', 10000, 2000],
            ['Sirup gula aren', 'ml', 3000, 500],
            ['Bubuk matcha', 'gram', 1200, 250],
            ['Biji pastry', 'pcs', 36, 8],
        ] as [$name, $unit, $stock, $minimum]) {
            $ingredient = BahanBaku::firstOrCreate(
                ['nama_bahan' => $name],
                ['satuan' => $unit, 'stok_saat_ini' => $stock, 'batas_minimum' => $minimum],
            );

            if ($ingredient->wasRecentlyCreated && $stock > 0) {
                MutasiStok::create([
                    'id_bahan' => $ingredient->id_bahan,
                    'id_pengguna' => $admin->id_pengguna,
                    'jenis_mutasi' => 'MASUK',
                    'jumlah' => $stock,
                    'catatan' => 'Stok awal dari seeder',
                    'tanggal_mutasi' => now(),
                ]);
            }
        }
    }
}
