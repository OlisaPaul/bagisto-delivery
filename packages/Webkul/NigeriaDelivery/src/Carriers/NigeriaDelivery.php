<?php

namespace Webkul\NigeriaDelivery\Carriers;

use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Models\CartShippingRate;
use Webkul\Shipping\Carriers\AbstractShipping;
use Webkul\NigeriaDelivery\Services\Courier\CourierInterface;
use Webkul\NigeriaDelivery\Helpers\Geocoder;

class NigeriaDelivery extends AbstractShipping
{
    /**
     * Shipping method carrier code.
     *
     * @var string
     */
    protected $code = 'nigeria_delivery';

    /**
     * Get the courier instance.
     *
     * @return CourierInterface
     */
    protected function getCourier(): CourierInterface
    {
        return app(CourierInterface::class);
    }

    /**
     * Calculate rate for Nigeria Delivery.
     *
     * @return \Webkul\Checkout\Models\CartShippingRate|false
     */
    public function calculate()
    {
        if (! $this->isAvailable()) {
            return false;
        }

        $cart = Cart::getCart();
        $shippingAddress = $cart->shipping_address;

        if (! $shippingAddress) {
            return false;
        }

        $pickupAddress = [
            'address' => config('nigeria-delivery.store_address'),
            'city'    => config('nigeria-delivery.store_city'),
            'state'   => config('nigeria-delivery.store_state'),
            'country' => 'NG',
            'latitude' => (float) config('nigeria-delivery.store_latitude', 6.4524337),
            'longitude' => (float) config('nigeria-delivery.store_longitude', 3.3903842),
            'name' => config('nigeria-delivery.store_name', 'Store'),
            'phone' => config('nigeria-delivery.store_phone', ''),
        ];

        // Get customer coordinates from city
        $customerCoords = Geocoder::getCoordinates($shippingAddress->city, $shippingAddress->state);

        // Build delivery address - use address if available, otherwise construct from city/state/country
        $addressString = null;
        
        if ($shippingAddress->address) {
            // The address field contains the full street address as a string
            $addressString = $shippingAddress->address;
        }
        
        // Fallback: construct address from city, state, country if address is not available
        if (empty($addressString)) {
            $addressParts = array_filter([
                $shippingAddress->city,
                $shippingAddress->state,
                $shippingAddress->country,
            ]);
            $addressString = implode(', ', $addressParts);
        }
        
        $deliveryAddress = [
            'address' => $addressString,
            'city'    => $shippingAddress->city,
            'state'   => $shippingAddress->state,
            'country' => $shippingAddress->country,
            // Use stored coordinates if available, otherwise use geocoded coordinates
            'latitude' => $shippingAddress->latitude ?? $customerCoords['latitude'],
            'longitude' => $shippingAddress->longitude ?? $customerCoords['longitude'],
            'name' => $shippingAddress->first_name . ' ' . $shippingAddress->last_name,
            'phone' => $shippingAddress->phone ?? '',
            'email' => $shippingAddress->email ?? '',
        ];

        try {
            $price = $this->getCourier()->getEstimatedPrice($pickupAddress, $deliveryAddress);
        } catch (\Exception $e) {
            \Log::error('Nigeria Delivery price calculation failed', [
                'error' => $e->getMessage(),
                'pickup' => $pickupAddress,
                'delivery' => $deliveryAddress,
            ]);
            $price = 0;
        }

        $cartShippingRate = new CartShippingRate;

        $cartShippingRate->carrier = $this->getCode();
        $cartShippingRate->carrier_title = $this->getConfigData('title');
        $cartShippingRate->method = $this->getMethod();
        $cartShippingRate->method_title = $this->getConfigData('title');
        $cartShippingRate->method_description = $this->getConfigData('description');
        $cartShippingRate->price = core()->convertPrice($price);
        $cartShippingRate->base_price = $price;

        return $cartShippingRate;
    }
}
