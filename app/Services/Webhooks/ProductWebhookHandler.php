<?php

namespace App\Services\Webhooks;

use App\Models\Shop;
use App\Models\ShopProduct;
use Illuminate\Support\Facades\Log;

class ProductWebhookHandler
{
    /**
     * Handle product created event
     */
    public static function handleCreated(Shop $shop, array $data): void
    {
        try {
            ShopProduct::updateOrCreate(
                ['shopify_product_id' => $data['id']],
                [
                    'shop_id' => $shop->id,
                    'title' => $data['title'],
                    'description' => $data['body_html'] ?? null,
                    'vendor' => $data['vendor'] ?? null,
                    'product_type' => $data['product_type'] ?? null,
                    'handle' => $data['handle'],
                    'status' => $data['status'] ?? 'active',
                    'published_at' => $data['published_at'] ?? now(),
                    'tags' => json_encode(explode(',', $data['tags'] ?? '')),
                    'data' => json_encode($data),
                ]
            );

            Log::info("Product created: {$data['id']} for shop {$shop->shop_domain}");
        } catch (\Exception $e) {
            Log::error("Error handling product created: " . $e->getMessage());
        }
    }

    /**
     * Handle product updated event
     */
    public static function handleUpdated(Shop $shop, array $data): void
    {
        try {
            ShopProduct::updateOrCreate(
                ['shopify_product_id' => $data['id']],
                [
                    'shop_id' => $shop->id,
                    'title' => $data['title'],
                    'description' => $data['body_html'] ?? null,
                    'vendor' => $data['vendor'] ?? null,
                    'product_type' => $data['product_type'] ?? null,
                    'handle' => $data['handle'],
                    'status' => $data['status'] ?? 'active',
                    'published_at' => $data['published_at'] ?? now(),
                    'tags' => json_encode(explode(',', $data['tags'] ?? '')),
                    'data' => json_encode($data),
                ]
            );

            Log::info("Product updated: {$data['id']} for shop {$shop->shop_domain}");
        } catch (\Exception $e) {
            Log::error("Error handling product updated: " . $e->getMessage());
        }
    }

    /**
     * Handle product deleted event
     */
    public static function handleDeleted(Shop $shop, array $data): void
    {
        try {
            ShopProduct::where('shopify_product_id', $data['id'])
                ->where('shop_id', $shop->id)
                ->forceDelete();

            Log::info("Product deleted: {$data['id']} for shop {$shop->shop_domain}");
        } catch (\Exception $e) {
            Log::error("Error handling product deleted: " . $e->getMessage());
        }
    }
}
