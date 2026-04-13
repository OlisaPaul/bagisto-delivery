<?php

use Illuminate\Support\Facades\Route;
use Webkul\Shop\Http\Controllers\CartController;
use Webkul\Shop\Http\Controllers\OnepageController;

/**
 * Cart routes.
 */
Route::controller(CartController::class)->prefix('checkout/cart')->group(function () {
    Route::get('', 'index')->name('shop.checkout.cart.index');
});


Route::controller(OnepageController::class)->prefix('checkout/onepage')->group(function () {
    Route::get('', 'index')->name('shop.checkout.onepage.index');

    Route::get('success', 'success')->name('shop.checkout.onepage.success');
});

/**
 * Flutterwave payment routes.
 */
use Webkul\Shop\Http\Controllers\FlutterwaveController;

Route::controller(FlutterwaveController::class)->prefix('flutterwave')->group(function () {
    Route::get('process', 'process')->name('flutterwave.process');
    
    Route::get('callback', 'callback')->name('flutterwave.callback');
    
    Route::post('webhook', 'webhook')->name('flutterwave.webhook');
});

