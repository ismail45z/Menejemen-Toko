<?php

use App\Http\Controllers\CustomerController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin,kasir')->group(function () {
    Route::get('/pelanggan', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/pelanggan', [CustomerController::class, 'store'])->name('customers.store');
    Route::put('/pelanggan/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::post('/pelanggan/{customer}/tukar-poin', [CustomerController::class, 'redeem'])->name('customers.redeem');
});
