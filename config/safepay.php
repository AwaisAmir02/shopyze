<?php

/*
 * Safepay (https://getsafepay.com), used when PAYMENT_GATEWAY=safepay. The
 * keys are in its dashboard under Developers; sandbox and production have
 * their own. The sandbox takes test cards only, so nobody is charged there.
 */

return [

    'environment' => env('SAFEPAY_ENVIRONMENT', 'sandbox'), // or "production"

    // Developers > API: the public key ("sec_...") and the secret key.
    'api_key' => env('SAFEPAY_API_KEY'),
    'secret_key' => env('SAFEPAY_SECRET_KEY'),

    // Developers > Endpoints > View shared secret, of the endpoint
    // https://<CENTRAL_DOMAIN>/webhooks/payments/safepay
    'webhook_secret' => env('SAFEPAY_WEBHOOK_SECRET'),

];
