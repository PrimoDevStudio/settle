<?php

namespace Settle;

use Illuminate\Support\Facades\Route;
use Settle\Http\Controllers\BillingController;

class Settle
{
    /**
     * Register the billing portal routes. Call from routes/web.php:
     *
     *     Settle::routes();                       // /billing, behind auth
     *     Settle::routes('account/billing', ['web', 'auth', 'verified']);
     */
    public static function routes(string $prefix = 'billing', array $middleware = ['web', 'auth']): void
    {
        Route::prefix($prefix)->middleware($middleware)->name('settle.')->group(function () {
            Route::get('/', [BillingController::class, 'show'])->name('portal');
            Route::post('subscribe', [BillingController::class, 'subscribe'])->name('subscribe');
            Route::get('return', [BillingController::class, 'returned'])->name('return');
            Route::post('swap', [BillingController::class, 'swap'])->name('swap');
            Route::post('cancel', [BillingController::class, 'cancel'])->name('cancel');
            Route::post('resume', [BillingController::class, 'resume'])->name('resume');
            Route::get('card', [BillingController::class, 'card'])->name('card');
        });
    }

    public static function fake(): bool
    {
        return (bool) config('settle.fake');
    }
}
