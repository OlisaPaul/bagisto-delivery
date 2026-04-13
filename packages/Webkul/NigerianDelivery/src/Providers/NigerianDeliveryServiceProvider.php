<?php

namespace Webkul\NigerianDelivery\Providers;

use Illuminate\Support\ServiceProvider;

class NigerianDeliveryServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
        
        // $this->loadRoutesFrom(__DIR__ . '/../Routes/web.php');
        // $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'nigerian-delivery');
        
        $this->publishes([
            __DIR__ . '/../Config/nigerian-delivery.php' => config_path('nigerian-delivery.php'),
        ]);

        $this->mergeConfigFrom(
            __DIR__ . '/../Config/admin-menu.php', 'menu.admin'
        );
    }

    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../Config/nigerian-delivery.php', 'nigerian-delivery'
        );

        $this->app->register(EventServiceProvider::class);
    }
}
