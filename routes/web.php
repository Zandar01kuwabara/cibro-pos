<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'index'])->name('home');
Route::get('/menu/{menu}', [StorefrontController::class, 'show'])->name('menu.show');
Route::post('/pesanan', [StorefrontController::class, 'order'])->name('orders.store');
Route::get('/pesanan/{reference}', [StorefrontController::class, 'confirmation'])->name('orders.confirmation');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::prefix('panel')->name('panel.')->middleware(['auth', 'role:ADMIN,KASIR'])->group(function () {
    Route::get('/', [PanelController::class, 'dashboard'])->name('dashboard');
    Route::get('/pos', [PanelController::class, 'pos'])->name('pos');
    Route::post('/pos', [TransactionController::class, 'store'])->name('pos.store');
    Route::post('/pesanan-onsite/{pesanan}/bayar', [TransactionController::class, 'fulfillOnsite'])->name('onsite.fulfill');
    Route::get('/pesanan-onsite/{pesanan}/tiket-dapur', [PanelController::class, 'onsiteTicket'])->name('onsite.ticket');
    Route::get('/pesanan-onsite', [PanelController::class, 'onsiteOrders'])->name('onsite');
    Route::get('/transaksi', [PanelController::class, 'transactions'])->name('transactions');
    Route::get('/transaksi/{transaksi}', [PanelController::class, 'receipt'])->name('receipt');
    Route::get('/transaksi/{transaksi}/tiket-dapur', [PanelController::class, 'transactionTicket'])->name('transaction.ticket');
    Route::get('/laporan', [PanelController::class, 'reports'])->name('reports');
    Route::get('/laporan/export', [PanelController::class, 'export'])->name('reports.export');
    Route::get('/stok', [PanelController::class, 'inventory'])->name('inventory');

    Route::middleware('role:ADMIN')->group(function () {
        Route::get('/menu', [PanelController::class, 'menu'])->name('menu');
        Route::post('/kategori', [MenuController::class, 'storeCategory'])->name('categories.store');
        Route::put('/kategori/{kategori}', [MenuController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/kategori/{kategori}', [MenuController::class, 'deleteCategory'])->name('categories.destroy');
        Route::post('/menu', [MenuController::class, 'store'])->name('menu.store');
        Route::put('/menu/{menu}', [MenuController::class, 'update'])->name('menu.update');
        Route::delete('/menu/{menu}', [MenuController::class, 'delete'])->name('menu.destroy');
        Route::post('/stok', [InventoryController::class, 'store'])->name('inventory.store');
        Route::put('/stok/{bahan}', [InventoryController::class, 'update'])->name('inventory.update');
        Route::delete('/stok/{bahan}', [InventoryController::class, 'delete'])->name('inventory.destroy');
        Route::post('/stok/{bahan}/mutasi', [InventoryController::class, 'mutation'])->name('inventory.mutation');
        Route::post('/transaksi/{transaksi}/koreksi', [TransactionController::class, 'correct'])->name('transactions.correct');
        Route::get('/pengguna', [PanelController::class, 'users'])->name('users');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::put('/pengguna/{pengguna}', [UserController::class, 'update'])->name('users.update');
    });
});
