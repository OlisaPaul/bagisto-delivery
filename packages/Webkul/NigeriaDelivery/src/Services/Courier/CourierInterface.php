<?php

namespace Webkul\NigeriaDelivery\Services\Courier;

interface CourierInterface
{
    public function createDelivery(array $orderData): array;
    public function getDeliveryStatus(string $trackingId): array;
    public function cancelDelivery(string $trackingId): bool;
    public function getEstimatedPrice(array $pickupAddress, array $deliveryAddress): float;
}
