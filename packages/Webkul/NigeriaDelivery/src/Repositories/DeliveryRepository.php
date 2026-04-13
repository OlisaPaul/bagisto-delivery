<?php

namespace Webkul\NigeriaDelivery\Repositories;

use Webkul\Core\Eloquent\Repository;

class DeliveryRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return mixed
     */
    public function model()
    {
        return 'Webkul\NigeriaDelivery\Models\Delivery';
    }

    /**
     * Find delivery by order ID
     *
     * @param int $orderId
     * @return mixed
     */
    public function findByOrderId($orderId)
    {
        return $this->findOneByField('order_id', $orderId);
    }
}
