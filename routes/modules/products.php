<?php

use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin')->group(function () {
    Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
    Route::post('/produk', [ProductController::class, 'store'])->name('products.store');
    Route::put('/produk/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::patch('/produk/{product}/harga', [ProductController::class, 'quickPrice'])->name('products.quick-price');
    Route::post('/produk/{product}/satuan', [ProductController::class, 'storeUnit'])->name('products.units.store');
    Route::delete('/satuan/{unit}', [ProductController::class, 'destroyUnit'])->name('products.units.destroy');
    Route::delete('/produk/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::post('/kategori', [ProductController::class, 'storeCategory'])->name('categories.store');
});
