<?php

use App\Http\Controllers\ReportController;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureCashier;
use Illuminate\Support\Facades\Route;

// MSP-32: backend riwayat transaksi dan laporan penjualan.
Route::middleware(['auth', EnsureActiveUser::class, EnsureCashier::class])->prefix('internal-api')->name('reports.')->group(function () {
    Route::get('/history', [ReportController::class, 'history'])->name('history');
    Route::get('/sales', [ReportController::class, 'sales'])->name('sales');
});
