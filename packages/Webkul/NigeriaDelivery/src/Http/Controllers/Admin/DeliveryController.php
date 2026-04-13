<?php

namespace Webkul\NigeriaDelivery\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\NigeriaDelivery\Repositories\DeliveryRepository;
use Webkul\NigeriaDelivery\Services\DeliveryService;

class DeliveryController extends Controller
{
    public function __construct(
        protected DeliveryRepository $deliveryRepository,
        protected DeliveryService $deliveryService
    ) {}

    public function index()
    {
        $deliveries = $this->deliveryRepository->with('order')->paginate(20);

        return view('nigeria-delivery::admin.deliveries.index', compact('deliveries'));
    }

    public function edit(int $id)
    {
        $delivery = $this->deliveryRepository->findOrFail($id);

        return view('nigeria-delivery::admin.deliveries.edit', compact('delivery'));
    }

    public function update(Request $request, int $id)
    {
        // Simple update logic
        $delivery = $this->deliveryRepository->findOrFail($id);
        
        $this->deliveryService->updateStatus($delivery->order, $request->input('status', $delivery->status));

        session()->flash('success', 'Delivery status updated successfully.');

        return redirect()->route('admin.deliveries.index');
    }

    public function reassign(Request $request, int $id)
    {
        $delivery = $this->deliveryRepository->findOrFail($id);

        $delivery->update([
            'assigned_rider_name' => $request->input('rider_name'),
            'rider_phone' => $request->input('rider_phone'),
        ]);

        session()->flash('success', 'Rider reassigned successfully.');

        return redirect()->back();
    }
}
