<?php

namespace App\Services;

use App\Models\Shop;
use App\Services\Shopify\ShopifyClient;
use Illuminate\Support\Facades\Log;

/**
 * Shopify API Service
 * 
 * High-level interface for common Shopify API operations
 * Uses ShopifyClient for actual HTTP requests
 * 
 * @package App\Services
 */
class ShopifyApiService
{
    protected ShopifyClient $client;
    protected Shop $shop;

    /**
     * Initialize service with a shop
     */
    public function __construct(Shop $shop)
    {
        $this->shop = $shop;
        $this->client = new ShopifyClient($shop->shop_domain, $shop->access_token);
    }

    /**
     * Get all products
     */
    public function getProducts(array $query = []): array
    {
        try {
            return $this->client->get('products', array_merge([
                'limit' => 250,
            ], $query));
        } catch (\Exception $e) {
            Log::error("Failed to get products for {$this->shop->shop_domain}: {$e->getMessage()}");
            throw $e;
        }
    }

    /**
     * Get a single product
     */
    public function getProduct(string $productId): array
    {
        try {
            return $this->client->get("products/{$productId}");
        } catch (\Exception $e) {
            Log::error("Failed to get product {$productId}: {$e->getMessage()}");
            throw $e;
        }
    }

    /**
     * Create a product
     */
    public function createProduct(array $product): array
    {
        try {
            return $this->client->post('products', ['product' => $product]);
        } catch (\Exception $e) {
            Log::error("Failed to create product: {$e->getMessage()}");
            throw $e;
        }
    }

    /**
     * Update a product
     */
    public function updateProduct(string $productId, array $product): array
    {
        try {
            return $this->client->put("products/{$productId}", ['product' => $product]);
        } catch (\Exception $e) {
            Log::error("Failed to update product {$productId}: {$e->getMessage()}");
            throw $e;
        }
    }

    /**
     * Delete a product
     */
    public function deleteProduct(string $productId): void
    {
        try {
            $this->client->delete("products/{$productId}");
        } catch (\Exception $e) {
            Log::error("Failed to delete product {$productId}: {$e->getMessage()}");
            throw $e;
        }
    }

    /**
     * Get all orders
     */
    public function getOrders(array $query = []): array
    {
        try {
            return $this->client->get('orders', array_merge([
                'limit' => 250,
                'status' => 'any',
            ], $query));
        } catch (\Exception $e) {
            Log::error("Failed to get orders: {$e->getMessage()}");
            throw $e;
        }
    }

    /**
     * Get a single order
     */
    public function getOrder(string $orderId): array
    {
        try {
            return $this->client->get("orders/{$orderId}");
        } catch (\Exception $e) {
            Log::error("Failed to get order {$orderId}: {$e->getMessage()}");
            throw $e;
        }
    }

    /**
     * Get shop information
     */
    public function getShopInfo(): array
    {
        try {
            return $this->client->get('shop');
        } catch (\Exception $e) {
            Log::error("Failed to get shop info: {$e->getMessage()}");
            throw $e;
        }
    }

    /**
     * Create a webhook subscription
     */
    public function createWebhook(string $topic, string $address): array
    {
        try {
            return $this->client->post('webhooks', [
                'webhook' => [
                    'topic' => $topic,
                    'address' => $address,
                    'format' => 'json',
                ],
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to create webhook for topic {$topic}: {$e->getMessage()}");
            throw $e;
        }
    }

    /**
     * Get all webhooks
     */
    public function getWebhooks(): array
    {
        try {
            return $this->client->get('webhooks');
        } catch (\Exception $e) {
            Log::error("Failed to get webhooks: {$e->getMessage()}");
            throw $e;
        }
    }

    /**
     * Delete a webhook
     */
    public function deleteWebhook(string $webhookId): void
    {
        try {
            $this->client->delete("webhooks/{$webhookId}");
        } catch (\Exception $e) {
            Log::error("Failed to delete webhook {$webhookId}: {$e->getMessage()}");
            throw $e;
        }
    }
}
