<?php

use Illuminate\Support\Facades\Http;

// Test Kwik API directly
$baseUrl = 'https://staging-api-test.kwik.delivery/';
$accessToken = 'f5a4279a6be46ee5915bcde914ddff0a';
$domainName = 'staging-client-panel.kwik.delivery';

$payload = [
    'domain_name' => $domainName,
    'access_token' => $accessToken,
    'vendor_id' => 3611,
    'user_id' => 1,
    'form_id' => 2,
    'is_multiple_tasks' => 0,
    'timezone' => 60,
    'has_pickup' => 1,
    'has_delivery' => 1,
    'layout_type' => 0,
    'auto_assignment' => 1,
    'pickups' => [[
        'address' => 'Broad St, Lagos Island, Lagos 102273, Lagos, Nigeria',
        'name' => 'Donraph Business & Co. Ltd',
        'phone' => '+2347067730668',
        'latitude' => 6.4524337,
        'longitude' => 3.3903842,
    ]],
    'deliveries' => [[
        'address' => 'Test Address, Ikeja, Lagos',
        'name' => 'Test Customer',
        'phone' => '+2348012345678',
        'email' => 'test@example.com',
        'latitude' => 6.5244,
        'longitude' => 3.3792,
    ]],
    'payment_method' => 32,
];

echo "Testing Kwik API...\n";
echo "Endpoint: {$baseUrl}create_task_via_api\n\n";

$response = Http::timeout(30)->post($baseUrl . 'create_task_via_api', $payload);

echo "Status Code: " . $response->status() . "\n";
echo "Response:\n";
print_r($response->json());
