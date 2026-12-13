<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureCashier;
use App\Models\Category;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

// Tambahkan route fitur internal ke grup ini agar membutuhkan akun aktif.
Route::middleware(['auth', EnsureActiveUser::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::view('/pesanan/buat', 'order.create')->middleware(EnsureCashier::class)->name('order.form');
    Route::view('/pembayaran', 'payment.index')->middleware(EnsureCashier::class)->name('payment.page');
    Route::view('/pesanan', 'order.index')->middleware(EnsureCashier::class)->name('order.list');
    Route::view('/riwayat', 'report.history')->middleware(EnsureCashier::class)->name('report.history');
    Route::view('/laporan', 'report.sales')->middleware(EnsureCashier::class)->name('report.sales');
    Route::get('/menu', fn () => view('menu.index', [
        'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
    ]))->middleware(EnsureCashier::class)->name('menu.manage');
});

require __DIR__.'/menu-backend.php';

require __DIR__.'/order-backend.php';

require __DIR__.'/payment-backend.php';

require __DIR__.'/report-backend.php';
