<?php

use App\Http\Controllers\DemoController;
use Illuminate\Support\Facades\Route;
use Settle\Settle;

Route::view('/', 'home')->name('home');

Route::get('login', [DemoController::class, 'login'])->name('login');
Route::post('login/{user}', [DemoController::class, 'loginAs'])->name('login.as');
Route::post('logout', [DemoController::class, 'logout'])->name('logout');

Route::middleware(['auth', 'settle.subscribed'])->group(function () {
    Route::get('boards', [DemoController::class, 'boards'])->name('boards');
});

Route::middleware('auth')->prefix('demo')->name('demo.')->group(function () {
    Route::post('simulate/{event}', [DemoController::class, 'simulate'])
        ->whereIn('event', ['renewal', 'failed', 'not-renew'])
        ->name('simulate');
});

Settle::routes();
