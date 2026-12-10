<?php

use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin')->group(function () {
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::post('/laporan/pengeluaran', [ReportController::class, 'storeExpense'])->name('reports.expense');
    Route::get('/laporan/export', [ReportController::class, 'exportCsv'])->name('reports.export');
    Route::get('/laporan/shift', [ReportController::class, 'shiftReport'])->name('reports.shift');
});
