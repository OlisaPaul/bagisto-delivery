<?php

namespace Webkul\NigeriaDelivery\Http\Controllers\Shop;

use Illuminate\Http\Request;
use Webkul\Shop\Http\Controllers\Controller;
use Webkul\NigeriaDelivery\Repositories\DeliveryRepository;
use Webkul\Sales\Repositories\OrderRepository;

class TrackingController extends Controller
{
    public function __construct(
        protected DeliveryRepository $deliveryRepository,
        protected OrderRepository $orderRepository
    ) {}

    public function show(string $orderNumber)
    {
        $order = $this->orderRepository->findOneByField('increment_id', $orderNumber);

        if (!$order) {
            abort(404, 'Order not found');
        }

        $delivery = $this->deliveryRepository->findByOrderId($order->id);

        if (!$delivery) {
             // Handle case where order exists but no delivery record (e.g. old orders)
             return redirect()->route('shop.customer.orders.view', $order->id);
        }

        $timeline = $this->buildTimeline($delivery);

        return view('nigeria-delivery::shop.tracking.index', compact('order', 'delivery', 'timeline'));
    }

    protected function buildTimeline($delivery): array
    {
        $statuses = ['pending', 'picked', 'shipped', 'out_for_delivery', 'delivered'];
        $currentIndex = array_search($delivery->status, $statuses);

        return collect($statuses)->map(function ($status, $index) use ($currentIndex, $delivery) {
            return [
                'status' => $status,
                'label' => ucwords(str_replace('_', ' ', $status)),
                'completed' => $index <= $currentIndex,
                'current' => $index === $currentIndex,
                'timestamp' => $index <= $currentIndex ? $delivery->updated_at : null,
            ];
        })->toArray();
    }
}
