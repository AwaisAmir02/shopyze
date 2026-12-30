<?php

use App\Http\Controllers\Client\Plugins\WebhookDeliveryController;
use Illuminate\Support\Facades\Route;

// Screens of the Custom Webhook plugin: owner only and while it is on (see routes/client.php)
Route::get('deliveries', [WebhookDeliveryController::class, 'index'])->name('deliveries.index');
Route::post('deliveries/test', [WebhookDeliveryController::class, 'test'])->middleware('throttle:10,10,webhook-test')->name('deliveries.test');
