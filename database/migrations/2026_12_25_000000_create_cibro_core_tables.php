<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('PENGGUNA', function (Blueprint $table) {
            $table->id('id_pengguna');
            $table->string('nama_pengguna');
            $table->string('username')->unique();
            $table->string('password_hash');
            $table->enum('role', ['ADMIN', 'KASIR']);
            $table->boolean('status_akun')->default(true);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('KATEGORI_MENU', function (Blueprint $table) {
            $table->id('id_kategori');
            $table->string('nama_kategori')->unique();
        });

        Schema::create('MENU', function (Blueprint $table) {
            $table->id('id_menu');
            $table->foreignId('id_kategori')->constrained('KATEGORI_MENU', 'id_kategori')->restrictOnDelete();
            $table->string('nama_menu');
            $table->decimal('harga', 12, 2);
            $table->enum('status_ketersediaan', ['AVAILABLE', 'UNAVAILABLE'])->default('AVAILABLE');
        });

        Schema::create('TRANSAKSI', function (Blueprint $table) {
            $table->id('id_transaksi');
            $table->foreignId('id_kasir')->constrained('PENGGUNA', 'id_pengguna')->restrictOnDelete();
            $table->foreignId('id_admin_koreksi')->nullable()->constrained('PENGGUNA', 'id_pengguna')->nullOnDelete();
            $table->string('nomor_transaksi')->unique();
            $table->timestamp('waktu_transaksi')->useCurrent();
            $table->decimal('total_pembayaran', 12, 2);
            $table->decimal('uang_diterima', 12, 2);
            $table->decimal('kembalian', 12, 2);
            $table->enum('metode_pembayaran', ['TUNAI'])->default('TUNAI');
            $table->enum('status_transaksi', ['SELESAI', 'DIBATALKAN'])->default('SELESAI');
            $table->text('alasan_koreksi')->nullable();
            $table->timestamp('waktu_koreksi')->nullable();
        });

        Schema::create('DETAIL_TRANSAKSI', function (Blueprint $table) {
            $table->id('id_detail_transaksi');
            $table->foreignId('id_transaksi')->constrained('TRANSAKSI', 'id_transaksi')->cascadeOnDelete();
            $table->foreignId('id_menu')->constrained('MENU', 'id_menu')->restrictOnDelete();
            $table->unsignedInteger('jumlah');
            $table->decimal('harga_satuan', 12, 2);
            $table->text('catatan_pesanan')->nullable();
        });

        Schema::create('BAHAN_BAKU', function (Blueprint $table) {
            $table->id('id_bahan');
            $table->string('nama_bahan')->unique();
            $table->string('satuan');
            $table->decimal('stok_saat_ini', 12, 3)->default(0);
            $table->decimal('batas_minimum', 12, 3)->default(0);
        });

        Schema::create('MUTASI_STOK', function (Blueprint $table) {
            $table->id('id_mutasi');
            $table->foreignId('id_bahan')->constrained('BAHAN_BAKU', 'id_bahan')->restrictOnDelete();
            $table->foreignId('id_pengguna')->constrained('PENGGUNA', 'id_pengguna')->restrictOnDelete();
            $table->timestamp('tanggal_mutasi')->useCurrent();
            $table->enum('jenis_mutasi', ['MASUK', 'KELUAR', 'PENYESUAIAN']);
            $table->decimal('jumlah', 12, 3);
            $table->text('catatan')->nullable();
        });

        Schema::create('PESANAN_ONSITE', function (Blueprint $table) {
            $table->id('id_pesanan_onsite');
            $table->string('referensi')->unique();
            $table->string('nama_pelanggan')->nullable();
            $table->enum('status_pesanan', ['MENUNGGU_KASIR', 'DIPROSES', 'SELESAI', 'DIBATALKAN'])->default('MENUNGGU_KASIR');
            $table->decimal('total_pesanan', 12, 2);
            $table->timestamp('waktu_pesanan')->useCurrent();
        });

        Schema::create('DETAIL_PESANAN_ONSITE', function (Blueprint $table) {
            $table->id('id_detail_pesanan_onsite');
            $table->foreignId('id_pesanan_onsite')->constrained('PESANAN_ONSITE', 'id_pesanan_onsite')->cascadeOnDelete();
            $table->foreignId('id_menu')->constrained('MENU', 'id_menu')->restrictOnDelete();
            $table->unsignedInteger('jumlah');
            $table->decimal('harga_satuan', 12, 2);
            $table->text('catatan_pesanan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('DETAIL_PESANAN_ONSITE');
        Schema::dropIfExists('PESANAN_ONSITE');
        Schema::dropIfExists('MUTASI_STOK');
        Schema::dropIfExists('BAHAN_BAKU');
        Schema::dropIfExists('DETAIL_TRANSAKSI');
        Schema::dropIfExists('TRANSAKSI');
        Schema::dropIfExists('MENU');
        Schema::dropIfExists('KATEGORI_MENU');
        Schema::dropIfExists('PENGGUNA');
    }
};
