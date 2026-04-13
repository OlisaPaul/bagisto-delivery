<?php

namespace Webkul\NigerianDelivery\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event handler mappings for the application.
     *
     * @var array
     */
    protected $listen = [
        'sales.order.save.after' => [
            'Webkul\NigerianDelivery\Listeners\OrderPlacedListener',
        ],
    ];
}
