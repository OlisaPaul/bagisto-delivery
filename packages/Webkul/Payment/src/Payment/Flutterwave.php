<?php

namespace Webkul\Payment\Payment;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

use Illuminate\Support\Facades\Storage;

class Flutterwave extends Payment
{
    /**
     * Payment method code.
     *
     * @var string
     */
    protected $code = 'flutterwave';

    /**
     * Get redirect url after placing order.
     *
     * @return string
     */
    public function getRedirectUrl()
    {
        return route('flutterwave.process');
    }

    /**
     * Initialize Flutterwave payment.
     *
     * @param  array  $cart
     * @return array
     */
    public function initializePayment($cart)
    {
        $publicKey = $this->getConfigData('public_key');
        $secretKey = $this->getConfigData('secret_key');
        $testMode = $this->getConfigData('test_mode');

        if (empty($publicKey) || empty($secretKey)) {
            throw new \Exception('Flutterwave API keys not configured');
        }

        $billingAddress = $cart->billing_address;
        
        $logo = $this->getLogoUrl();

        $payload = [
            'tx_ref' => 'FLW_' . $cart->id . '_' . time(),
            'amount' => $cart->grand_total,
            'currency' => $cart->cart_currency_code,
            'redirect_url' => route('flutterwave.callback'),
            'customer' => [
                'email' => $billingAddress->email,
                'name' => $billingAddress->first_name . ' ' . $billingAddress->last_name,
                'phonenumber' => $billingAddress->phone ?? '',
            ],
            'customizations' => [
                'title' => config('app.name'),
                'description' => 'Cart #' . $cart->id,
                'logo' => $logo ?: asset('themes/default/assets/images/logo.svg'),
            ],
            'meta' => [
                'cart_id' => $cart->id,
                'billing_address' => [
                    'address' => $billingAddress->address1,
                    'city' => $billingAddress->city,
                    'state' => $billingAddress->state,
                    'country' => $billingAddress->country,
                    'postcode' => $billingAddress->postcode ?? '',
                ],
            ],
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $secretKey,
                'Content-Type' => 'application/json',
            ])->post('https://api.flutterwave.com/v3/payments', $payload);

            $data = $response->json();

            if ($response->successful() && $data['status'] === 'success') {
                return [
                    'success' => true,
                    'payment_link' => $data['data']['link'],
                    'tx_ref' => $payload['tx_ref'],
                ];
            }

            Log::error('Flutterwave initialization failed', ['response' => $data]);
            
            return [
                'success' => false,
                'message' => $data['message'] ?? 'Payment initialization failed',
            ];
        } catch (\Exception $e) {
            Log::error('Flutterwave API error', ['error' => $e->getMessage()]);
            
            return [
                'success' => false,
                'message' => 'Unable to connect to payment gateway',
            ];
        }
    }

    /**
     * Verify Flutterwave payment.
     *
     * @param  int  $transactionId
     * @return array
     */
    public function verifyPayment($transactionId)
    {
        $secretKey = $this->getConfigData('secret_key');

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $secretKey,
            ])->get("https://api.flutterwave.com/v3/transactions/{$transactionId}/verify");

            $data = $response->json();

            if ($response->successful() && $data['status'] === 'success') {
                return [
                    'success' => true,
                    'data' => $data['data'],
                ];
            }

            return [
                'success' => false,
                'message' => $data['message'] ?? 'Verification failed',
            ];
        } catch (\Exception $e) {
            Log::error('Flutterwave verification error', ['error' => $e->getMessage()]);
            
            return [
                'success' => false,
                'message' => 'Unable to verify payment',
            ];
        }
    }

    /**
     * Returns payment method image.
     *
     * @return string
     */
    public function getImage()
    {
        return $this->getLogoUrl();
    }
    
    /**
     * Get logo URL from config or return empty.
     */
    protected function getLogoUrl()
    {
        $logo = $this->getConfigData('logo');
        
        return $logo ? Storage::url($logo) : '';
    }
}
