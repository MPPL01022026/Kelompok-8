<?php

use App\Http\Controllers\OrderController;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureCashier;
use Illuminate\Support\Facades\Route;

// Session authentication and CSRF protection are supplied by web.php.
Route::middleware(['auth', EnsureActiveUser::class, EnsureCashier::class])->prefix('internal-api/orders')->name('orders.')->group(function () {
    Route::get('/create', [OrderController::class, 'create'])->name('create');
    Route::get('/unpaid', [OrderController::class, 'unpaid'])->name('unpaid');
    Route::get('/', [OrderController::class, 'index'])->name('index');
    Route::patch('/{order}/status', [OrderController::class, 'updateStatus'])->name('status');
    Route::post('/', [OrderController::class, 'store'])->name('store');
});
