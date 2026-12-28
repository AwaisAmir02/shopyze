<?php

/*
 * The gateway that takes payments for themes. "fake" marks every payment as
 * paid without charging anyone, and refuses to run in production.
 */

return [

    'gateway' => env('PAYMENT_GATEWAY', 'fake'),

    'gateways' => [
        'fake' => App\Services\Payments\FakeGateway::class,
    ],

];
