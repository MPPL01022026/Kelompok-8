<?php

use App\Http\Controllers\ReportController;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureCashier;
use Illuminate\Support\Facades\Route;

// MSP-32: backend riwayat transaksi dan laporan penjualan.
// Riwayat dibuka untuk kasir dan admin, laporan penjualan dan ekspor CSV hanya admin.
Route::middleware(['auth', EnsureActiveUser::class])->prefix('internal-api')->name('reports.')->group(function () {
    Route::get('/history', [ReportController::class, 'history'])->middleware(EnsureCashier::class)->name('history');
    Route::get('/sales/export', [ReportController::class, 'exportSalesCsv'])->middleware(EnsureAdmin::class)->name('sales.export');
    Route::get('/sales', [ReportController::class, 'sales'])->middleware(EnsureAdmin::class)->name('sales');
});
