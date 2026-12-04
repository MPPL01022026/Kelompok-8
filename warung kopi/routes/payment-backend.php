<?php

use App\Http\Controllers\PaymentController;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureCashier;
use Illuminate\Support\Facades\Route;

// Same session authentication and CSRF protection as the order backend.
Route::middleware(['auth', EnsureActiveUser::class, EnsureCashier::class])
    ->prefix('internal-api/orders/{order}')->name('payments.')
    ->group(function () {
        Route::get('/payment', [PaymentController::class, 'show'])->name('show');
        Route::post('/payment', [PaymentController::class, 'process'])->name('process');
        Route::get('/receipt', [PaymentController::class, 'receipt'])->name('receipt');
    });
