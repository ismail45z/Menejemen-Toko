<?php

use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin')->group(function () {
    Route::get('/pengaturan', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/pengaturan/toko', [SettingController::class, 'updateStore'])->name('settings.store');
    Route::post('/pengaturan/pengguna', [SettingController::class, 'storeUser'])->name('settings.users.store');
    Route::patch('/pengaturan/pengguna/{user}/toggle', [SettingController::class, 'toggleUser'])->name('settings.users.toggle');
    Route::get('/pengaturan/backup', [SettingController::class, 'backupDatabase'])->name('settings.backup');
});
