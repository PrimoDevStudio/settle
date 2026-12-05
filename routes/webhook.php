<?php

use Illuminate\Support\Facades\Route;
use Settle\Http\Controllers\WebhookController;
use Settle\Http\Middleware\VerifyWebhookSignature;

Route::post(config('settle.webhook.path'), WebhookController::class)
    ->middleware(array_merge(config('settle.webhook.middleware', []), [VerifyWebhookSignature::class]))
    ->name('settle.webhook');
