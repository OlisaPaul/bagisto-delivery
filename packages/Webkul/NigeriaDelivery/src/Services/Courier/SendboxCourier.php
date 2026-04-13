<?php

namespace Webkul\NigeriaDelivery\Services\Courier;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendboxCourier implements CourierInterface
{
    protected string $baseUrl;
    protected string $accessToken;

    public function __construct()
    {
        $this->baseUrl = config('nigeria-delivery.sendbox.api_url', 'https://live.sendbox.co/shipping/');
        $this->accessToken = config('nigeria-delivery.sendbox.access_token');
    }

    public function createDelivery(array $orderData): array
    {
        $payload = $this->prepareShipmentPayload($orderData);

        $response = Http::withHeaders([
            'Authorization' => $this->accessToken,
            'Content-Type' => 'application/json',
        ])->post($this->baseUrl . 'shipments', $payload);

        if ($response->failed()) {
            Log::error('Sendbox create delivery failed', [
                'status' => $response->status(),
                'response' => $response->json(),
            ]);
        }

        return $response->json();
    }

    public function getDeliveryStatus(string $trackingId): array
    {
        $response = Http::withHeaders([
            'Authorization' => $this->accessToken,
            'Content-Type' => 'application/json',
        ])->get($this->baseUrl . 'shipments/' . $trackingId);

        return $response->json();
    }

    public function cancelDelivery(string $trackingId): bool
    {
        // Sendbox doesn't have a direct cancel endpoint in the docs
        // You may need to update shipment status or contact support
        Log::warning('Sendbox cancel delivery not implemented', ['tracking_id' => $trackingId]);
        return false;
    }

    public function getEstimatedPrice(array $pickupAddress, array $deliveryAddress): float
    {
        $payload = [
            'origin' => $pickupAddress,
            'destination' => $deliveryAddress,
            'weight' => 1, // Default weight, should be passed from order
            'dimension' => [
                'length' => 1,
                'width' => 1,
                'height' => 1,
            ],
            'incoming_option' => 'pickup',
            'region' => 'NG',
            'service_type' => 'local',
            'package_type' => 'general',
            'total_value' => 0,
            'currency' => 'NGN',
            'channel_code' => 'api',
            'pickup_date' => now()->addDay()->format('Y-m-d'),
            'items' => [],
            'service_code' => 'standard',
        ];

        $response = Http::withHeaders([
            'Authorization' => $this->accessToken,
            'Content-Type' => 'application/json',
        ])->post($this->baseUrl . 'shipment_delivery_quote', $payload);

        if ($response->failed()) {
            Log::error('Sendbox get estimated price failed', $response->json());
            return 0;
        }

        $data = $response->json();
        
        // Extract the minimum fee from the quotes
        if (isset($data['quotes']) && is_array($data['quotes']) && count($data['quotes']) > 0) {
            return (float) ($data['quotes'][0]['fee'] ?? 0);
        }

        return 0;
    }

    protected function prepareShipmentPayload(array $orderData): array
    {
        return [
            'origin' => [
                'first_name' => explode(' ', $orderData['pickup_name'])[0] ?? 'Store',
                'last_name' => explode(' ', $orderData['pickup_name'])[1] ?? 'Admin',
                'street' => $orderData['pickup_address'],
                'street_line_2' => '',
                'state' => config('nigeria-delivery.store_state', 'Lagos'),
                'email' => config('mail.from.address'),
                'city' => config('nigeria-delivery.store_city', 'Lagos'),
                'country' => 'NG',
                'post_code' => config('nigeria-delivery.store_postcode', '100001'),
                'phone' => $orderData['pickup_phone'],
            ],
            'destination' => [
                'first_name' => explode(' ', $orderData['customer_name'])[0] ?? 'Customer',
                'last_name' => explode(' ', $orderData['customer_name'])[1] ?? '',
                'street' => $orderData['delivery_address'],
                'street_line_2' => '',
                'state' => $orderData['customer_state'] ?? 'Lagos',
                'email' => $orderData['customer_email'] ?? '',
                'city' => $orderData['customer_city'] ?? 'Lagos',
                'country' => 'NG',
                'post_code' => $orderData['customer_postcode'] ?? '',
                'phone' => $orderData['customer_phone'],
            ],
            'weight' => $orderData['weight'] ?? 1,
            'dimension' => [
                'length' => $orderData['length'] ?? 1,
                'width' => $orderData['width'] ?? 1,
                'height' => $orderData['height'] ?? 1,
            ],
            'incoming_option' => 'pickup',
            'region' => 'NG',
            'service_type' => 'local',
            'package_type' => 'general',
            'total_value' => $orderData['total_value'] ?? 0,
            'currency' => 'NGN',
            'channel_code' => 'api',
            'pickup_date' => now()->addDay()->format('Y-m-d'),
            'items' => $orderData['items'] ?? [],
            'service_code' => 'standard',
        ];
    }
}
