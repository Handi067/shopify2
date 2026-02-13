<?php

use App\Http\Controllers\ShopifyAuthController;
use App\Http\Controllers\Shopify\WebhookController;
use App\Http\Controllers\ShopifyProductController;
use App\Http\Controllers\ShopifyOrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Shopify Routes
|--------------------------------------------------------------------------
|
| These routes handle Shopify OAuth, webhooks, and API operations
|
*/

Route::prefix('shopify')->name('shopify.')->group(function () {
    /*
    |--------------------------------------------------------------------------
    | OAuth/Installation Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('auth')->name('auth.')->group(function () {
        // Initiate installation: GET /shopify/auth/install?shop=example.myshopify.com
        Route::get('install', [ShopifyAuthController::class, 'install'])
            ->name('install');

        // OAuth callback: GET /shopify/auth/callback
        Route::get('callback', [ShopifyAuthController::class, 'callback'])
            ->name('callback');
    });

    /*
    |--------------------------------------------------------------------------
    | Webhook Routes (Unauthenticated but signed)
    |--------------------------------------------------------------------------
    */
    Route::post('webhooks', [WebhookController::class, 'handle'])
        ->name('webhook')
        ->middleware(\App\Http\Middleware\VerifyShopifyWebhookSignature::class);
});

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| These routes provide access to shop data via API
|
*/
Route::prefix('api')->group(function () {
    Route::prefix('shops/{shop}')->group(function () {
        // Products
        Route::apiResource('products', ShopifyProductController::class);

        // Orders
        Route::apiResource('orders', ShopifyOrderController::class)->only(['index', 'show']);
    });
});
