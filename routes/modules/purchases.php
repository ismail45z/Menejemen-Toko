<?php

use App\Http\Controllers\PurchaseController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin')->group(function () {
    Route::get('/pembelian', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::post('/pembelian', [PurchaseController::class, 'store'])->name('purchases.store');
    Route::post('/pembelian/{purchase}/bayar', [PurchaseController::class, 'pay'])->name('purchases.pay');
    Route::post('/supplier', [PurchaseController::class, 'storeSupplier'])->name('suppliers.store');
    Route::put('/supplier/{supplier}', [PurchaseController::class, 'updateSupplier'])->name('suppliers.update');
});
