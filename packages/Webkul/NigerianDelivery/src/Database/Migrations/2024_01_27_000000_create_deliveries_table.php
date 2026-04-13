<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('order_id');
            $table->string('courier_name'); // 'kwik', 'sendbox', etc.
            $table->string('tracking_id')->nullable();
            $table->string('status')->default('pending'); // pending, assigned, shipped, delivered, cancelled
            $table->json('rider_info')->nullable(); // Store rider name, phone, bike number
            $table->text('pickup_details')->nullable();
            $table->text('delivery_details')->nullable();
            $table->timestamps();

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};
