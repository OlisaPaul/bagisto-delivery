<?php

namespace Webkul\NigerianDelivery\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class KwikService
{
    protected $baseUrl;
    protected $token;

    public function __construct()
    {
        $this->baseUrl = config('nigerian-delivery.kwik.api_url');
    }

    /**
     * Authenticate and retrieve access token
     */
    public function login()
    {
        // TODO: Verify endpoint and payload from Kwik Docs
        $response = Http::post($this->baseUrl . '/business_app_login', [
            'email' => config('nigerian-delivery.kwik.api_key'), // Assuming key serves as identifier or using separate email/password config if needed
            'password' => '...', // Need to check if auth is Key-based or User-based. 
            // For now, assuming API Key is sent in headers or streamlined auth.
        ]);

        if ($response->successful()) {
            $this->token = $response->json()['data']['token'] ?? null;
            return $this->token;
        }

        Log::error('Kwik Login Failed: ' . $response->body());
        return null;
    }

    /**
     * Assign a delivery task for an order
     */
    public function assignDelivery($order, $pickupDetails)
    {
        if (!$this->token) {
            $this->login();
        }

        // Map Bagisto Address to Kwik Payload
        $shippingAddress = $order->shipping_address;

        $payload = [
            'pickup_address' => $pickupDetails['address'],
            'pickup_name' => $pickupDetails['name'],
            'pickup_phone' => $pickupDetails['phone'],
            'delivery_address' => $shippingAddress->address1 . ' ' . $shippingAddress->address2,
            'delivery_name' => $shippingAddress->first_name . ' ' . $shippingAddress->last_name,
            'delivery_phone' => $shippingAddress->phone,
            'parcel_description' => 'Hair Products Order #' . $order->id,
            // 'is_cod' => $order->payment->method == 'cashondelivery' ? 1 : 0
        ];

        $response = Http::withToken($this->token)->post($this->baseUrl . '/jobs', $payload);

        if ($response->successful()) {
            return $response->json();
            // Expected return: ['job_id' => '...', 'tracking_url' => '...']
        }

        Log::error('Kwik Task Creation Failed: ' . $response->body());
        return null;
    }

    /**
     * Get Status of a delivery
     */
    public function getStatus($trackingId)
    {
        if (!$this->token) $this->login();

        $response = Http::withToken($this->token)->get($this->baseUrl . '/jobs/' . $trackingId);
        
        return $response->json();
    }
}
