<?php

namespace Webkul\NigeriaDelivery\Services\Notification;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TermiiService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected string $senderId;

    public function __construct()
    {
        $this->baseUrl = config('nigeria-delivery.termii.api_url', 'https://api.ng.termii.com');
        $this->apiKey = config('nigeria-delivery.termii.api_key');
        $this->senderId = config('nigeria-delivery.termii.sender_id');
    }

    public function sendSms(string $phone, string $message): array
    {
        $phone = $this->formatNigerianPhone($phone);

        $response = Http::post($this->baseUrl . '/api/sms/send', [
            'api_key' => $this->apiKey,
            'to' => $phone,
            'from' => $this->senderId,
            'sms' => $message,
            'type' => 'plain',
            'channel' => 'dnd', // Optimized for transactional messages
        ]);

        $result = $response->json();

        if ($response->failed()) {
            Log::error('Termii SMS failed', [
                'phone' => $phone,
                'error' => $result,
            ]);
        }

        return $result;
    }

    protected function formatNigerianPhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);

        if (str_starts_with($phone, '0')) {
            $phone = '234' . substr($phone, 1);
        }

        if (!str_starts_with($phone, '234')) {
            $phone = '234' . $phone;
        }

        return $phone;
    }
}
