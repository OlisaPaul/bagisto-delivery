<?php

use Illuminate\Support\Facades\Route;
use Webkul\NigeriaDelivery\Http\Controllers\Admin\DeliveryController;

Route::group(['middleware' => ['web', 'admin'], 'prefix' => 'admin/deliveries'], function () {
    Route::get('', [DeliveryController::class, 'index'])->name('admin.deliveries.index');
    Route::get('edit/{id}', [DeliveryController::class, 'edit'])->name('admin.deliveries.edit');
    Route::put('update/{id}', [DeliveryController::class, 'update'])->name('admin.deliveries.update');
    Route::post('reassign/{id}', [DeliveryController::class, 'reassign'])->name('admin.deliveries.reassign');
});
