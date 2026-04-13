<?php

return [
    'kwik' => [
        'api_url' => env('KWIK_API_URL', 'https://api.kwik.delivery'),
        'api_key' => env('KWIK_API_KEY', ''),
        'sandbox_mode' => env('KWIK_SANDBOX_MODE', true),
    ],
    'termii' => [
        'api_url' => env('TERMII_API_URL', 'https://api.ng.termii.com'),
        'api_key' => env('TERMII_API_KEY', ''),
        'sender_id' => env('TERMII_SENDER_ID', 'N-Alert'),
    ],
    'default_courier' => 'kwik',
];
