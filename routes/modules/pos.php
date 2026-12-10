<?php

use App\Http\Controllers\PosController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin,kasir')->group(function () {
    Route::get('/kasir', [PosController::class, 'index'])->name('pos.index');
    Route::post('/kasir/transaksi', [PosController::class, 'store'])->name('pos.store');
    Route::post('/kasir/transaksi/{sale}/void', [PosController::class, 'void'])->name('pos.void');
    Route::get('/kasir/struk/{sale}', [PosController::class, 'receipt'])->name('pos.receipt');
});
