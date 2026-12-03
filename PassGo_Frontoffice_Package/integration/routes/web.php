<?php

use App\Http\Controllers\DemoController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));
Route::get('/frontoffice', fn () => redirect('/frontoffice/'));
Route::get('/login', [DemoController::class, 'login'])->name('login');
Route::post('/login', [DemoController::class, 'authenticate'])->name('login.submit');
Route::post('/logout', [DemoController::class, 'logout'])->name('logout');

Route::middleware('demo.auth')->prefix('admin')->group(function () {
    Route::get('/', [DemoController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/pesanan/export', [DemoController::class, 'exportOrders'])->name('admin.export.orders');
    Route::post('/pesanan/{id}/confirm-payment', [DemoController::class, 'confirmPayment'])
        ->whereUuid('id')
        ->name('admin.orders.confirm-payment');

    $modules = 'wisata|paket-tiket|oleh-oleh|mitra-umkm|eco-wallet|petugas-hub|galeri|pesanan|keranjang|pembayaran|pickup-hub|pickup-locker|promo|ulasan|pengguna|group-trip|trip-anggota|kas-trip|pengeluaran-trip|smart-budget|split-bill|tagihan-anggota|rencana-smart-budget|riwayat-pengguna';

    Route::get('/{module}', [DemoController::class, 'index'])
        ->where('module', $modules)
        ->name('admin.module');
    Route::post('/{module}', [DemoController::class, 'store'])
        ->where('module', $modules)
        ->name('admin.module.store');
    Route::put('/{module}/{id}', [DemoController::class, 'update'])
        ->where('module', $modules)
        ->name('admin.module.update');
    Route::delete('/{module}/{id}', [DemoController::class, 'destroy'])
        ->where('module', $modules)
        ->name('admin.module.destroy');
});
