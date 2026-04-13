<?php

namespace Webkul\NigerianDelivery\Listeners;

use Illuminate\Support\Facades\Log;
use Webkul\NigerianDelivery\Services\KwikService;
use Webkul\NigerianDelivery\Services\TermiiService;
use Webkul\Sales\Contracts\Order;
use DB;

class OrderPlacedListener
{
    protected $kwikService;
    protected $termiiService;

    public function __construct(KwikService $kwikService, TermiiService $termiiService)
    {
        $this->kwikService = $kwikService;
        $this->termiiService = $termiiService;
    }

    /**
     * Handle the event.
     *
     * @param  \Webkul\Sales\Contracts\Order  $order
     * @return void
     */
    public function handle(Order $order)
    {
        Log::info('NigerianDelivery: Order Placed Listener Triggered for Order ' . $order->id);

        try {
            // Assign Rider via Kwik
            // Pickup details normally come from Inventory Source or Admin Config
            // For MVP, using static/placeholder pickup info or config
            $pickupDetails = [
                'name' => 'Hair Store Warehouse',
                'address' => '123 Lagos St, Ikeja',
                'phone' => '08012345678', // This should be in config
            ];

            $task = $this->kwikService->assignDelivery($order, $pickupDetails);

            if ($task) {
                // Update Delivery Record in DB
                // Need to use the model I haven't created yet? Or DB facade for speed now
                DB::table('deliveries')->insert([
                    'order_id' => $order->id,
                    'courier_name' => 'kwik',
                    'tracking_id' => $task['tracking_id'] ?? null,
                    'status' => 'assigned', // pending pickup
                    'rider_info' => json_encode($task),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Send SMS to Customer
                $message = "Thanks for your order #{$order->id}. A rider has been assigned. Track here: " . ($task['tracking_url'] ?? '');
                $this->termiiService->sendSms($order->shipping_address->phone, $message);
            } else {
                Log::warning('NigerianDelivery: Failed to assign rider for Order ' . $order->id);
            }

        } catch (\Exception $e) {
            Log::error('NigerianDelivery Error: ' . $e->getMessage());
        }
    }
}
