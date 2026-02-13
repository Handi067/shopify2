<?php

namespace App\Services\Webhooks;

use App\Models\Shop;
use App\Models\ShopOrder;
use Illuminate\Support\Facades\Log;

class OrderWebhookHandler
{
    /**
     * Handle order created event
     */
    public static function handleCreated(Shop $shop, array $data): void
    {
        try {
            ShopOrder::updateOrCreate(
                ['shopify_order_id' => $data['id']],
                [
                    'shop_id' => $shop->id,
                    'order_number' => $data['order_number'],
                    'customer_id' => $data['customer']['id'] ?? null,
                    'email' => $data['email'] ?? $data['customer']['email'] ?? null,
                    'phone' => $data['phone'] ?? $data['customer']['phone'] ?? null,
                    'status' => $data['status'] ?? 'pending',
                    'financial_status' => $data['financial_status'] ?? null,
                    'fulfillment_status' => $data['fulfillment_status'] ?? null,
                    'total_price' => $data['total_price'],
                    'subtotal_price' => $data['subtotal_price'] ?? null,
                    'total_tax' => $data['total_tax'] ?? null,
                    'total_shipping' => $data['total_shipping_price_set']['shop_money']['amount'] ?? null,
                    'currency' => $data['currency'],
                    'created_at_shopify' => $data['created_at'],
                    'updated_at_shopify' => $data['updated_at'],
                    'data' => json_encode($data),
                ]
            );

            Log::info("Order created: {$data['id']} for shop {$shop->shop_domain}");
        } catch (\Exception $e) {
            Log::error("Error handling order created: " . $e->getMessage());
        }
    }

    /**
     * Handle order updated event
     */
    public static function handleUpdated(Shop $shop, array $data): void
    {
        try {
            ShopOrder::updateOrCreate(
                ['shopify_order_id' => $data['id']],
                [
                    'shop_id' => $shop->id,
                    'order_number' => $data['order_number'],
                    'customer_id' => $data['customer']['id'] ?? null,
                    'email' => $data['email'] ?? $data['customer']['email'] ?? null,
                    'phone' => $data['phone'] ?? $data['customer']['phone'] ?? null,
                    'status' => $data['status'] ?? 'pending',
                    'financial_status' => $data['financial_status'] ?? null,
                    'fulfillment_status' => $data['fulfillment_status'] ?? null,
                    'total_price' => $data['total_price'],
                    'subtotal_price' => $data['subtotal_price'] ?? null,
                    'total_tax' => $data['total_tax'] ?? null,
                    'total_shipping' => $data['total_shipping_price_set']['shop_money']['amount'] ?? null,
                    'currency' => $data['currency'],
                    'created_at_shopify' => $data['created_at'],
                    'updated_at_shopify' => $data['updated_at'],
                    'data' => json_encode($data),
                ]
            );

            Log::info("Order updated: {$data['id']} for shop {$shop->shop_domain}");
        } catch (\Exception $e) {
            Log::error("Error handling order updated: " . $e->getMessage());
        }
    }

    /**
     * Handle order fulfilled event
     */
    public static function handleFulfilled(Shop $shop, array $data): void
    {
        try {
            ShopOrder::where('shopify_order_id', $data['id'])
                ->where('shop_id', $shop->id)
                ->update([
                    'fulfillment_status' => $data['fulfillment_status'] ?? 'fulfilled',
                    'data' => json_encode($data),
                ]);

            Log::info("Order fulfilled: {$data['id']} for shop {$shop->shop_domain}");
        } catch (\Exception $e) {
            Log::error("Error handling order fulfilled: " . $e->getMessage());
        }
    }

    /**
     * Handle order cancelled event
     */
    public static function handleCancelled(Shop $shop, array $data): void
    {
        try {
            ShopOrder::where('shopify_order_id', $data['id'])
                ->where('shop_id', $shop->id)
                ->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                    'data' => json_encode($data),
                ]);

            Log::info("Order cancelled: {$data['id']} for shop {$shop->shop_domain}");
        } catch (\Exception $e) {
            Log::error("Error handling order cancelled: " . $e->getMessage());
        }
    }
}
