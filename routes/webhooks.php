<?php

use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\StorePaymentWebhookController;
use Illuminate\Support\Facades\Route;

// Calls from other servers, on the central host. Outside the "web" group: they
// have no session or CSRF token, and are trusted by their signature instead.
Route::post('webhooks/payments/{gateway}', PaymentWebhookController::class)->name('webhooks.payments');

// Safepay about the payments of a store's shoppers
Route::post('webhooks/stores/{store}/payments', StorePaymentWebhookController::class)->whereNumber('store')->name('webhooks.store-payments');
