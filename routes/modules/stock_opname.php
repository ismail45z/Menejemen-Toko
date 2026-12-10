<?php

use App\Http\Controllers\StockOpnameController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin')->group(function () {
    Route::get('/stok-opname', [StockOpnameController::class, 'index'])->name('stock-opname.index');
    Route::post('/stok-opname', [StockOpnameController::class, 'store'])->name('stock-opname.store');
});
