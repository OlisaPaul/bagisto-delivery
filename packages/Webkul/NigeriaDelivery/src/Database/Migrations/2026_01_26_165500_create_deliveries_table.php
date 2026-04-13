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
            $table->unsignedBigInteger('order_id');
            $table->string('courier_name')->default('kwik');
            $table->string('tracking_id')->nullable();
            $table->enum('status', ['pending', 'picked', 'shipped', 'out_for_delivery', 'delivered', 'failed'])->default('pending');
            $table->string('assigned_rider_name')->nullable();
            $table->string('rider_phone')->nullable();
            $table->text('pickup_address')->nullable();
            $table->text('delivery_address')->nullable();
            $table->decimal('delivery_fee', 10, 2)->nullable();
            $table->timestamp('estimated_delivery_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->text('proof_of_delivery')->nullable(); // JSON for photo/signature URLs
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('order_id')
                  ->references('id')
                  ->on('orders')
                  ->onDelete('cascade');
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
