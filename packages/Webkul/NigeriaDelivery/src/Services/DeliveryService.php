<?php

namespace Webkul\NigeriaDelivery\Services;

use Webkul\NigeriaDelivery\Repositories\DeliveryRepository;
use Webkul\NigeriaDelivery\Services\Courier\CourierInterface;
use Webkul\NigeriaDelivery\Services\Notification\TermiiService;
use Webkul\Sales\Models\Order;
use Illuminate\Support\Facades\Log;
use Exception;

class DeliveryService
{
    public function __construct(
        protected DeliveryRepository $deliveryRepository,
        protected CourierInterface $courier,
        protected TermiiService $termiiService
    ) {}

    public function assignRider(Order $order)
    {
        $orderData = $this->prepareOrderData($order);
        
        try {
            Log::info('Attempting to create Kwik delivery', [
                'order_id' => $order->id,
                'order_increment_id' => $order->increment_id,
                'delivery_address' => $orderData['delivery_address'],
            ]);
            
            $courierResponse = $this->courier->createDelivery($orderData);
            
            Log::info('Kwik API response received', [
                'order_id' => $order->id,
                'response' => $courierResponse,
            ]);
            
            $delivery = $this->deliveryRepository->create([
                'order_id' => $order->id,
                'courier_name' => config('nigeria-delivery.courier_method', 'kwik'),
                'tracking_id' => $courierResponse['data']['unique_order_id'] ?? $courierResponse['data']['pickups'][0]['job_id'] ?? null,
                'status' => 'pending',
                'assigned_rider_name' => $courierResponse['rider_name'] ?? null,
                'rider_phone' => $courierResponse['rider_phone'] ?? null,
                'delivery_address' => $orderData['delivery_address'],
                'delivery_fee' => $courierResponse['fare'] ?? $courierResponse['fee'] ?? 0,
            ]);
            
            Log::info('Delivery record created', [
                'delivery_id' => $delivery->id,
                'tracking_id' => $delivery->tracking_id,
            ]);
            
            $this->sendNotification($order, 'confirmed');

            return $delivery;
        } catch (Exception $e) {
            Log::error('Kwik delivery creation failed', [
                'order_id' => $order->id,
                'order_increment_id' => $order->increment_id,
                'error_message' => $e->getMessage(),
                'error_trace' => $e->getTraceAsString(),
            ]);
            
            // Create a failed delivery record for tracking
            try {
                $this->deliveryRepository->create([
                    'order_id' => $order->id,
                    'courier_name' => config('nigeria-delivery.courier_method', 'kwik'),
                    'tracking_id' => null,
                    'status' => 'failed',
                    'delivery_address' => $orderData['delivery_address'] ?? 'Unknown',
                    'notes' => 'Failed to create delivery: ' . $e->getMessage(),
                ]);
            } catch (Exception $createException) {
                Log::error('Failed to create failed delivery record', [
                    'error' => $createException->getMessage(),
                ]);
            }
            
            return null; 
        }
    }

    public function updateStatus(Order $order, string $status)
    {
        $delivery = $this->deliveryRepository->findByOrderId($order->id);
        
        if ($delivery) {
            $updateData = ['status' => $status];
            if ($status === 'delivered') {
                $updateData['delivered_at'] = now();
            }
            
            $delivery->update($updateData);
            $this->sendNotification($order, $status);
            
            return $delivery;
        }
        
        return null;
    }

    public function sendNotification(Order $order, string $status): void
    {
        if ($order->shipping_address && $order->shipping_address->phone) {
            $phone = $order->shipping_address->phone;
            $message = $this->getNotificationMessage($order, $status);
            
            $this->termiiService->sendSms($phone, $message);
        }
    }

    protected function getNotificationMessage(Order $order, string $status): string
    {
        $templates = [
            'confirmed' => "Your order #{$order->increment_id} is confirmed. We'll notify you when it ships.",
            'shipped' => "Your order #{$order->increment_id} has been shipped! Track: " . route('shop.tracking.index', $order->increment_id),
            'out_for_delivery' => "Your order #{$order->increment_id} is out for delivery. Rider will arrive soon!",
            'delivered' => "Your order #{$order->increment_id} has been delivered. Thank you for shopping with us!",
        ];

        return $templates[$status] ?? "Order #{$order->increment_id} status: {$status}";
    }

    protected function prepareOrderData(Order $order): array
    {
        $shippingAddress = $order->shipping_address;
        
        // Get delivery coordinates from city and state
        $deliveryCoords = \Webkul\NigeriaDelivery\Helpers\Geocoder::getCoordinates(
            $shippingAddress->city,
            $shippingAddress->state
        );
        
        return [
            'pickup_address' => config('nigeria-delivery.store_address', 'Lagos Store'),
            'pickup_name' => config('nigeria-delivery.store_name', config('app.name')),
            'pickup_phone' => config('nigeria-delivery.store_phone', ''),
            'delivery_address' => implode(', ', array_filter([
                $shippingAddress->address,
                $shippingAddress->city,
                $shippingAddress->state,
            ])),
            'delivery_latitude' => $deliveryCoords['latitude'],
            'delivery_longitude' => $deliveryCoords['longitude'],
            'customer_name' => $shippingAddress->first_name . ' ' . $shippingAddress->last_name,
            'customer_phone' => $shippingAddress->phone,
            'customer_email' => $shippingAddress->email ?? $order->customer_email,
            'customer_state' => $shippingAddress->state,
            'customer_city' => $shippingAddress->city,
            'customer_postcode' => $shippingAddress->postcode,
            'order_id' => $order->increment_id,
            'total_value' => $order->grand_total,
            'weight' => 1, // Default weight, can be calculated from order items
            'items' => $this->prepareOrderItems($order),
        ];
    }

    protected function prepareOrderItems(Order $order): array
    {
        $items = [];
        
        foreach ($order->items as $item) {
            $items[] = [
                'name' => $item->name,
                'quantity' => (int) $item->qty_ordered,
                'value' => (float) $item->price,
                'weight' => 1, // Default weight per item
                'description' => $item->name,
            ];
        }
        
        return $items;
    }
}
