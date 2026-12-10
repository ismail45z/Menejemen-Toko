<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;

// Katalog Web Publik (Order Online / WhatsApp)
Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::post('/katalog', [CatalogController::class, 'store'])->name('catalog.store');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    /*
     * Setiap modul punya file rute sendiri di routes/modules/*.php
     * agar mudah dikelola (dashboard, kasir, produk, stok opname, kasbon,
     * pembelian, pelanggan, pesan antar, laporan, pengaturan).
     */
    foreach (glob(__DIR__.'/modules/*.php') as $moduleRoutes) {
        require $moduleRoutes;
    }
});
