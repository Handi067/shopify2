<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create webhook_logs table to track received webhooks.
     * Used for debugging and ensuring idempotency.
     */
    public function up(): void
    {
        Schema::create('webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->onDelete('cascade');
            $table->string('topic')->comment('e.g., orders/create, app/uninstalled');
            $table->text('payload')->comment('Raw webhook payload');
            $table->string('hmac')->comment('HMAC signature from header');
            $table->boolean('verified')->default(false)->comment('Whether HMAC was valid');
            $table->timestamp('processed_at')->nullable();
            $table->text('error')->nullable()->comment('Error message if processing failed');
            $table->timestamps();

            // Indexes for querying
            $table->index(['shop_id', 'topic']);
            $table->index('verified');
            $table->index('processed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_logs');
    }
};
