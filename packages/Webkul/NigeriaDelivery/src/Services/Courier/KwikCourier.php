<?php

namespace Webkul\NigeriaDelivery\Services\Courier;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Webkul\Core\Core;
use Webkul\Core\Models\CoreConfig;

class KwikCourier implements CourierInterface
{
    protected string $baseUrl;
    protected string $accessToken;
    protected string $domainName;
    protected int $vendorId;
    protected int $userId;
    protected int $formId;
    protected int $customerId;
    protected ?string $loginEndpoint;
    protected ?string $loginEmail;
    protected ?string $loginPassword;
    protected ?string $loginDomainName;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) $this->getAdminOrConfigValue(
            'kwik_api_url',
            config('nigeria-delivery.kwik.api_url', 'https://staging-api-test.kwik.delivery/')
        ), '/') . '/';

        $this->accessToken = (string) $this->getAdminOrConfigValue(
            'kwik_access_token',
            config('nigeria-delivery.kwik.access_token')
        );

        $this->domainName = (string) $this->getAdminOrConfigValue(
            'kwik_domain_name',
            config('nigeria-delivery.kwik.domain_name')
        );

        $this->vendorId = (int) $this->getAdminOrConfigValue(
            'kwik_vendor_id',
            config('nigeria-delivery.kwik.vendor_id', 0)
        );

        $this->userId = (int) $this->getAdminOrConfigValue(
            'kwik_user_id',
            config('nigeria-delivery.kwik.user_id', 1)
        );

        $this->formId = (int) $this->getAdminOrConfigValue(
            'kwik_form_id',
            config('nigeria-delivery.kwik.form_id', 2)
        );

        $this->customerId = (int) $this->getAdminOrConfigValue(
            'kwik_customer_id',
            config('nigeria-delivery.kwik.customer_id', 0)
        );

        $this->loginEndpoint = config('nigeria-delivery.kwik.login_endpoint');
        $this->loginEmail = config('nigeria-delivery.kwik.login_email');
        $this->loginPassword = config('nigeria-delivery.kwik.login_password');
        $this->loginDomainName = config('nigeria-delivery.kwik.login_domain_name')
            ?: $this->domainName;
    }

    public function createDelivery(array $orderData): array
    {
            $payload = [
            'domain_name' => $this->domainName,
            'access_token' => $this->accessToken,
            'vendor_id' => $this->vendorId,
            'is_multiple_tasks' => 1,
            'fleet_id' => '',
            'timezone' => $orderData['timezone'] ?? -60,
            'has_pickup' => 1,
            'has_delivery' => 1,
            'pickup_delivery_relationship' => 0,
            'layout_type' => 0,
            'auto_assignment' => 1,
            'team_id' => '',
            'pickups' => [[
                'address' => $orderData['pickup_address'],
                'name' => preg_replace('/[^a-zA-Z\s]/', '', $orderData['pickup_name'] ?? config('nigeria-delivery.store_name', 'Store')),
                'phone' => $orderData['pickup_phone'] ?? config('nigeria-delivery.store_phone'),
                'latitude' => $orderData['pickup_latitude'] ?? 6.4524337,
                'longitude' => $orderData['pickup_longitude'] ?? 3.3903842,
                'time' => now()->addMinutes(10)->format('Y-m-d H:i:s'),
                'email' => '',
            ]],
            'deliveries' => [[
                'address' => $orderData['delivery_address'],
                'name' => preg_replace('/[^a-zA-Z\s]/', '', $orderData['customer_name']),
                'phone' => $orderData['customer_phone'],
                'email' => $orderData['customer_email'] ?? '',
                'latitude' => $orderData['delivery_latitude'] ?? 0,
                'longitude' => $orderData['delivery_longitude'] ?? 0,
                'time' => now()->addMinutes(60)->format('Y-m-d H:i:s'), // Estimated delivery time
                'has_return_task' => false,
                'is_package_insured' => 0,
                'is_task_otp_required' => 0,
            ]],
            'insurance_amount' => 0,
            'total_no_of_tasks' => 1,
            'total_service_charge' => 0,
            'payment_method' => 2, // Kwik wallet payment
            'amount' => (string) ($orderData['total_value'] ?? '0'),
            'surge_cost' => 0,
            'surge_type' => 0,
            'delivery_instruction' => '',
            'loaders_amount' => 0,
            'loaders_count' => 0,
            'is_loader_required' => 0,
            'delivery_images' => '',
            'vehicle_id' => 1,
        ];

        // Log the full payload being sent to Kwik
        Log::debug('Kwik Access Token used: ' . $this->accessToken);
        Log::debug('Kwik createDelivery payload', ['payload' => $payload]);

        // Disable SSL verification for staging environment (certificate expired)
        $http = Http::timeout(30);
        if (str_contains($this->baseUrl, 'staging')) {
            $http = $http->withOptions(['verify' => false]);
        }
        $response = $this->sendKwikRequest('v2/create_task_via_vendor', $payload);

        // Log the full response
        Log::debug('Kwik createDelivery response', [
            'status' => $response->status(),
            'body' => $response->body(),
            'json' => $response->json(),
        ]);

        if ($response->failed()) {
            Log::error('Kwik create delivery failed', [
                'status' => $response->status(),
                'body' => $response->body(),
                'json' => $response->json(),
            ]);
        }

        return $response->json() ?? [];
    }

    public function getDeliveryStatus(string $trackingId): array
    {
        $response = $this->sendKwikRequest('get_task_details', [
            'domain_name' => $this->domainName,
            'access_token' => $this->accessToken,
            'job_id' => $trackingId,
        ]);

        return $response->json() ?? [];
    }

    public function cancelDelivery(string $trackingId): bool
    {
        $response = $this->sendKwikRequest('cancel_task', [
            'domain_name' => $this->domainName,
            'access_token' => $this->accessToken,
            'job_id' => $trackingId,
        ]);

        return $response->successful();
    }

    public function getEstimatedPrice(array $pickupAddress, array $deliveryAddress): float
    {
        // Build the payload with all required parameters from Kwik API docs
        $payload = [
            'domain_name' => $this->domainName,
            'access_token' => $this->accessToken,
            'vendor_id' => $this->vendorId,
            'user_id' => $this->userId,
            'form_id' => $this->formId,
            'is_multiple_tasks' => 0,
            'timezone' => 60,
            'has_pickup' => 1,
            'has_delivery' => 1,
            'layout_type' => 0,
            'auto_assignment' => 1,
            'pickups' => [[
                'address' => $pickupAddress['address'] ?? config('nigeria-delivery.store_address', 'Lagos, Nigeria'),
                'latitude' => $pickupAddress['latitude'] ?? 6.4524337,
                'longitude' => $pickupAddress['longitude'] ?? 3.3903842,
                'name' => $pickupAddress['name'] ?? config('nigeria-delivery.store_name', 'Store'),
                'phone' => $pickupAddress['phone'] ?? config('nigeria-delivery.store_phone', ''),
            ]],
            'deliveries' => [[
                'address' => $deliveryAddress['address'] ?? '',
                'latitude' => $deliveryAddress['latitude'] ?? 0,
                'longitude' => $deliveryAddress['longitude'] ?? 0,
                'name' => $deliveryAddress['name'] ?? 'Customer',
                'phone' => $deliveryAddress['phone'] ?? '',
                'email' => $deliveryAddress['email'] ?? '',
            ]],
            'payment_method' => 32,
        ];

        Log::debug('Kwik getEstimatedPrice payload', $payload);

        // Try send_payment_for_task endpoint which returns pricing
        // Disable SSL verification for staging environment (certificate expired)
        $http = Http::timeout(30);
        if (str_contains($this->baseUrl, 'staging')) {
            $http = $http->withOptions(['verify' => false]);
        }
        $response = $this->sendKwikRequest('send_payment_for_task', $payload);

        $data = $response->json();

        Log::debug('Kwik getEstimatedPrice response', [
            'status' => $response->status(),
            'body' => $data,
        ]);

        // Try to extract price from various possible response fields
        $price = 0;
        
        if (isset($data['data'])) {
            $taskData = $data['data'];
            
            // per_task_cost is the main price field in Kwik response
            $price = $taskData['per_task_cost'] 
                ?? $taskData['total_service_charge']
                ?? $taskData['amount']
                ?? $taskData['fare']
                ?? $taskData['delivery_charge']
                ?? 0;
        }
        
        // If still 0, check top-level response
        if ($price == 0) {
            $price = $data['per_task_cost']
                ?? $data['total_service_charge'] 
                ?? $data['amount']
                ?? $data['fare']
                ?? 0;
        }

        return (float) $price;
    }

    /**
     * Resolve Kwik settings from Bagisto system config first, then env-backed package config.
     */
    protected function getAdminOrConfigValue(string $field, mixed $fallback = null): mixed
    {
        try {
            $value = app(Core::class)->getConfigData('sales.carriers.nigeria_delivery.'.$field);

            return filled($value) ? $value : $fallback;
        } catch (\Throwable $exception) {
            return $fallback;
        }
    }

    /**
     * Send a Kwik request and retry once if the session token has expired.
     */
    protected function sendKwikRequest(string $endpoint, array $payload, bool $allowRetry = true)
    {
        $response = $this->kwikHttpClient()->post($this->baseUrl.$endpoint, $payload);

        if (
            $allowRetry
            && $this->isSessionExpiredResponse($response->json())
            && $this->refreshAccessToken()
        ) {
            $payload['access_token'] = $this->accessToken;

            return $this->sendKwikRequest($endpoint, $payload, false);
        }

        return $response;
    }

    /**
     * Create the shared Kwik HTTP client.
     */
    protected function kwikHttpClient()
    {
        $http = Http::timeout(30);

        if (str_contains($this->baseUrl, 'staging')) {
            $http = $http->withOptions(['verify' => false]);
        }

        return $http;
    }

    /**
     * Determine whether the response indicates an expired Kwik session.
     */
    protected function isSessionExpiredResponse(?array $data): bool
    {
        if (! is_array($data)) {
            return false;
        }

        $message = strtolower((string) ($data['message'] ?? ''));
        $status = (string) ($data['status'] ?? '');

        return $status === '101'
            || str_contains($message, 'session expired')
            || str_contains($message, 'logout and login again');
    }

    /**
     * Refresh the Kwik access token using env-backed login credentials.
     */
    protected function refreshAccessToken(): bool
    {
        if (
            empty($this->loginEmail)
            || empty($this->loginPassword)
            || empty($this->loginDomainName)
        ) {
            Log::warning('Kwik access token refresh skipped because login credentials are incomplete.');

            return false;
        }

        $loginEndpoint = $this->resolveLoginEndpoint();

        if (! $loginEndpoint) {
            Log::warning('Kwik access token refresh skipped because no login endpoint is configured.');

            return false;
        }

        $payload = [
            'domain_name' => $this->loginDomainName,
            'email'       => $this->loginEmail,
            'password'    => $this->loginPassword,
            'api_login'   => 1,
        ];

        $response = $this->kwikHttpClient()->post($loginEndpoint, $payload);
        $data = $response->json() ?? [];

        $freshToken = $data['access_token']
            ?? $data['app_access_token']
            ?? ($data['data']['access_token'] ?? null)
            ?? ($data['data']['app_access_token'] ?? null);

        if (
            ! $response->successful()
            || empty($freshToken)
        ) {
            Log::error('Kwik access token refresh failed', [
                'endpoint' => $loginEndpoint,
                'status'   => $response->status(),
                'body'     => $data,
            ]);

            return false;
        }

        $this->accessToken = (string) $freshToken;

        config(['nigeria-delivery.kwik.access_token' => $this->accessToken]);

        CoreConfig::updateOrCreate(
            [
                'code'         => 'sales.carriers.nigeria_delivery.kwik_access_token',
                'channel_code' => null,
                'locale_code'  => null,
            ],
            [
                'value' => $this->accessToken,
            ]
        );

        Log::info('Kwik access token refreshed successfully.');

        return true;
    }

    /**
     * Resolve the login endpoint for Kwik token refresh.
     */
    protected function resolveLoginEndpoint(): ?string
    {
        if (! empty($this->loginEndpoint)) {
            return str_starts_with($this->loginEndpoint, 'http')
                ? $this->loginEndpoint
                : $this->baseUrl.ltrim($this->loginEndpoint, '/');
        }

        return $this->baseUrl.'api_login';
    }
}
