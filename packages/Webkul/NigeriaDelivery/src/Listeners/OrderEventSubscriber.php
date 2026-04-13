<?php

namespace Webkul\NigeriaDelivery\Listeners;

use Webkul\NigeriaDelivery\Services\DeliveryService;
use Webkul\Sales\Models\Order;
use Illuminate\Support\Facades\Log;

class OrderEventSubscriber
{
    public function __construct(
        protected DeliveryService $deliveryService
    ) {}

    public function handleOrderPlaced($event): void
    {
        // Bagisto events might pass the order directly or an event object
        // Usually checkout.order.save.after passes the order instance
        $order = $event;

        if ($order instanceof Order) {
            // Only process if order has shipping address (physical delivery)
            if ($order->shipping_address) {
                Log::info('Order placed event received for delivery assignment', ['order_id' => $order->id]);
                $this->deliveryService->assignRider($order);
            }
        }
    }

    public function subscribe($events): array
    {
        return [
            'checkout.order.save.after' => 'handleOrderPlaced',
            'sales.order.placed' => 'handleOrderPlaced', // Fallback/Alternative event
        ];
    }
}
