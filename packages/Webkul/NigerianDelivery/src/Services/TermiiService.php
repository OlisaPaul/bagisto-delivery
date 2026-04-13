<?php

namespace Webkul\NigerianDelivery\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TermiiService
{
    protected $baseUrl;
    protected $apiKey;
    protected $senderId;

    public function __construct()
    {
        $this->baseUrl = config('nigerian-delivery.termii.api_url');
        $this->apiKey = config('nigerian-delivery.termii.api_key');
        $this->senderId = config('nigerian-delivery.termii.sender_id');
    }

    /**
     * Send SMS Notification
     */
    public function sendSms($phoneNumber, $message)
    {
        // Docs: https://developers.termii.com/messaging-api
        $payload = [
            'to' => $phoneNumber,
            'from' => $this->senderId,
            'sms' => $message,
            'type' => 'plain',
            'channel' => 'generic',
            'api_key' => $this->apiKey,
        ];

        $response = Http::post($this->baseUrl . '/api/sms/send', $payload);

        if ($response->successful()) {
            return $response->json();
        }

        Log::error('Termii SMS Failed: ' . $response->body());
        return null;
    }
}
