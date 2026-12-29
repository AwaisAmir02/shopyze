<?php

/*
 * The gateway that takes payments for themes and plugins. "fake" charges nobody and
 * refuses to run in production. Gateways no longer in use stay listed while
 * they have payments: their webhooks and status checks still go to them.
 */

return [

    'gateway' => env('PAYMENT_GATEWAY', 'fake'),

    'gateways' => [
        'fake' => App\Services\Payments\FakeGateway::class,
        'safepay' => App\Services\Payments\SafepayGateway::class, // config/safepay.php
    ],

    // What becomes of a payment at the fake gateway: paid, pending or failed.
    'fake_outcome' => env('PAYMENT_FAKE_OUTCOME', 'paid'),

];
