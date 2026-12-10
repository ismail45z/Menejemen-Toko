<?php

use App\Http\Controllers\DeliveryOrderController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin,kasir')->group(function () {
    Route::get('/pesan-antar', [DeliveryOrderController::class, 'index'])->name('orders.index');
    Route::post('/pesan-antar', [DeliveryOrderController::class, 'store'])->name('orders.store');
    Route::patch('/pesan-antar/{order}/status', [DeliveryOrderController::class, 'updateStatus'])->name('orders.status');
});
