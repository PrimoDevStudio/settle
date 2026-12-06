<?php

use Illuminate\Support\Facades\Route;
use Settle\Http\Controllers\FakeCheckoutController;

Route::prefix('settle/fake')->middleware('web')->name('settle.fake.')->group(function () {
    Route::get('checkout/{reference}', [FakeCheckoutController::class, 'show'])->name('checkout');
    Route::post('checkout/{reference}', [FakeCheckoutController::class, 'pay'])->name('pay');
    Route::get('manage/{code}', [FakeCheckoutController::class, 'manage'])->name('manage');
    Route::post('manage/{code}', [FakeCheckoutController::class, 'replace'])->name('replace');
});
