<?php

use Illuminate\Support\Facades\Route;
use Webkul\NigeriaDelivery\Http\Controllers\Shop\TrackingController;

Route::group(['middleware' => ['web', 'theme', 'locale', 'currency'], 'prefix' => 'track'], function () {
    Route::get('{orderNumber}', [TrackingController::class, 'show'])->name('shop.tracking.index');
});
