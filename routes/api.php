<?php

use App\Http\Controllers\ChargeController;
use App\Http\Controllers\PixWebhookController;
use App\Http\Middleware\VerifyPixSignature;
use Illuminate\Support\Facades\Route;

Route::post('/charges', [ChargeController::class, 'store']);
Route::get('/charges/{charge}', [ChargeController::class, 'show']);

Route::post('/webhooks/pix', PixWebhookController::class)
    ->middleware(VerifyPixSignature::class);
