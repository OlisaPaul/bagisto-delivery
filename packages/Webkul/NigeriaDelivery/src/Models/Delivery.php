<?php

namespace Webkul\NigeriaDelivery\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Sales\Models\Order;
use Webkul\NigeriaDelivery\Contracts\Delivery as DeliveryContract;

class Delivery extends Model
{
    protected $fillable = [
        'order_id',
        'courier_name',
        'tracking_id',
        'status',
        'assigned_rider_name',
        'rider_phone',
        'pickup_address',
        'delivery_address',
        'delivery_fee',
        'estimated_delivery_at',
        'delivered_at',
        'proof_of_delivery',
        'notes',
    ];

    /**
     * Get the order that owns the delivery.
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
