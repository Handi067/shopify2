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
        Schema::create('shop_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->onDelete('cascade');
            $table->bigInteger('shopify_order_id')->unique();
            $table->integer('order_number');
            $table->bigInteger('customer_id')->nullable();
            $table->string('email');
            $table->string('phone')->nullable();
            $table->enum('status', ['pending', 'completed', 'cancelled'])->default('pending');
            $table->enum('financial_status', ['authorized', 'pending', 'paid', 'refunded', 'voided'])->nullable();
            $table->enum('fulfillment_status', ['fulfilled', 'partial', 'unfulfilled', 'restocked', 'cancelled', 'on-demand'])->nullable();
            $table->decimal('total_price', 10, 2);
            $table->decimal('subtotal_price', 10, 2)->nullable();
            $table->decimal('total_tax', 10, 2)->nullable();
            $table->decimal('total_shipping', 10, 2)->nullable();
            $table->string('currency')->default('USD');
            $table->timestamp('created_at_shopify')->nullable();
            $table->timestamp('updated_at_shopify')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shop_orders');
    }
};
