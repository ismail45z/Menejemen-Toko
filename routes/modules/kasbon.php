<?php

use App\Http\Controllers\KasbonController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin,kasir')->group(function () {
    Route::get('/kasbon', [KasbonController::class, 'index'])->name('kasbon.index');
    Route::post('/kasbon/{sale}/bayar', [KasbonController::class, 'pay'])->name('kasbon.pay');
});
