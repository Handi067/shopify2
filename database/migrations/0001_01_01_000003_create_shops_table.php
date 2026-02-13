<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create shops table for multi-tenant Shopify stores.
     * Stores encrypted access tokens and shop information.
     */
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->string('shop_domain')->unique()->comment('Shop domain e.g. example-store.myshopify.com');
            $table->text('access_token')->comment('Encrypted access token');
            $table->json('scopes')->nullable()->comment('Authorized OAuth scopes');
            $table->timestamp('installed_at');
            $table->timestamp('uninstalled_at')->nullable();
            $table->timestamps();
            
            // Indexes for common queries
            $table->index('shop_domain');
            $table->index('installed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shops');
    }
};
