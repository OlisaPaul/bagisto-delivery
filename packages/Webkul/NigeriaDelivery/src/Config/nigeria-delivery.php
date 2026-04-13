<?php

return [
    'courier_method' => env('COURIER_METHOD', 'kwik'), // 'kwik' or 'sendbox'
    
    'kwik' => [
        'api_url' => env('KWIK_API_URL', 'https://staging-api-test.kwik.delivery/'),
        'access_token' => env('KWIK_ACCESS_TOKEN'),
        'domain_name' => env('KWIK_DOMAIN_NAME'),
        'vendor_id' => env('KWIK_VENDOR_ID'),
        'user_id' => env('KWIK_USER_ID', 1),
        'form_id' => env('KWIK_FORM_ID', 2),
        'customer_id' => env('KWIK_CUSTOMER_ID'),
        'login_endpoint' => env('KWIK_LOGIN_ENDPOINT'),
        'login_email' => env('KWIK_LOGIN_EMAIL'),
        'login_password' => env('KWIK_LOGIN_PASSWORD'),
        'login_domain_name' => env('KWIK_LOGIN_DOMAIN_NAME'),
    ],
    
    'sendbox' => [
        'api_url' => env('SENDBOX_API_URL', 'https://live.sendbox.co/shipping/'),
        'access_token' => env('SENDBOX_ACCESS_TOKEN'),
    ],
    
    'termii' => [
        'api_url' => env('TERMII_API_URL', 'https://api.ng.termii.com'),
        'api_key' => env('TERMII_API_KEY'),
        'sender_id' => env('TERMII_SENDER_ID'),
    ],
    'store_address' => env('STORE_ADDRESS'),
    'store_name' => env('STORE_NAME'),
    'store_phone' => env('STORE_PHONE'),
    'store_state' => env('STORE_STATE', 'Lagos'),
    'store_city' => env('STORE_CITY', 'Lagos'),
    'store_postcode' => env('STORE_POSTCODE', '100001'),
    'store_latitude' => env('STORE_LATITUDE', 6.4524337),
    'store_longitude' => env('STORE_LONGITUDE', 3.3903842),
];
