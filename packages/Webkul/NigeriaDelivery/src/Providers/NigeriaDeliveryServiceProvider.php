<?php

namespace Webkul\NigeriaDelivery\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Webkul\Core\Core;

class NigeriaDeliveryServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        // Register Nigeria Delivery carrier
        $this->app['config']->set('carriers.nigeria_delivery', [
            'code'        => 'nigeria_delivery',
            'title'       => 'Nigeria Delivery',
            'description' => 'Nigeria Delivery Shipping',
            'active'      => true,
            'class'       => 'Webkul\NigeriaDelivery\Carriers\NigeriaDelivery',
        ]);

        // Load routes
        $this->loadRoutesFrom(__DIR__ . '/../Routes/admin-routes.php');
        $this->loadRoutesFrom(__DIR__ . '/../Routes/shop-routes.php');

        // Load translations
        $this->loadTranslationsFrom(__DIR__ . '/../Resources/lang', 'nigeria-delivery');

        // Load views
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'nigeria-delivery');

        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        // Register event listeners
        Event::subscribe('Webkul\NigeriaDelivery\Listeners\OrderEventSubscriber');
    }

    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->registerConfig();

        $this->app->bind(
            \Webkul\NigeriaDelivery\Services\Courier\CourierInterface::class,
            function ($app) {
                $core = $app->make(Core::class);

                $courierMethod = $core->getConfigData('sales.carriers.nigeria_delivery.courier_method')
                    ?: config('nigeria-delivery.courier_method', 'kwik');
                
                switch ($courierMethod) {
                    case 'sendbox':
                        return new \Webkul\NigeriaDelivery\Services\Courier\SendboxCourier();
                    case 'kwik':
                    default:
                        return new \Webkul\NigeriaDelivery\Services\Courier\KwikCourier();
                }
            }
        );
    }

    /**
     * Register package config.
     *
     * @return void
     */
    protected function registerConfig()
    {
        $this->mergeConfigFrom(
            dirname(__DIR__) . '/Config/admin-menu.php', 'menu.admin'
        );

        $this->mergeConfigFrom(
            dirname(__DIR__) . '/Config/system.php', 'core'
        );

        $this->mergeConfigFrom(
            dirname(__DIR__) . '/Config/nigeria-delivery.php', 'nigeria-delivery'
        );

        $this->mergeConfigFrom(
            dirname(__DIR__) . '/Config/carriers.php', 'carriers'
        );
    }
}
