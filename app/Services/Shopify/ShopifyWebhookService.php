<?php

namespace App\Services\Shopify;

use App\Models\Shop;
use App\Models\WebhookLog;
use Illuminate\Support\Facades\Log;

/**
 * Shopify Webhook Service
 * 
 * Handles webhook registration, verification, and processing
 * 
 * @package App\Services\Shopify
 */
class ShopifyWebhookService
{
    /**
     * Register webhooks for a shop
     * 
     * @param Shop $shop
     * @return bool Success
     */
    public static function registerWebhooks(Shop $shop): bool
    {
        try {
            // Create API service for this shop
            $apiService = new \App\Services\ShopifyApiService($shop);

            // Get webhook base URL
            $webhookUrl = config('app.url') . '/api/webhooks/shopify';

            // Topics to register
            $topics = config('shopify.webhooks.topics', [
                'orders/create',
                'app/uninstalled',
            ]);

            foreach ($topics as $topic) {
                try {
                    $apiService->createWebhook($topic, $webhookUrl);
                    Log::info("Webhook registered: {$topic} for {$shop->shop_domain}");
                } catch (\Exception $e) {
                    Log::warning("Failed to register webhook {$topic}: {$e->getMessage()}");
                    // Continue with other topics even if one fails
                }
            }

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to register webhooks: {$e->getMessage()}");
            return false;
        }
    }

    /**
     * Unregister all webhooks for a shop
     * 
     * @param Shop $shop
     */
    public static function unregisterWebhooks(Shop $shop): void
    {
        try {
            $apiService = new \App\Services\ShopifyApiService($shop);
            $response = $apiService->getWebhooks();

            if (isset($response['webhooks'])) {
                foreach ($response['webhooks'] as $webhook) {
                    try {
                        $apiService->deleteWebhook($webhook['id']);
                        Log::info("Webhook deleted: {$webhook['id']}");
                    } catch (\Exception $e) {
                        Log::warning("Failed to delete webhook: {$e->getMessage()}");
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error("Failed to unregister webhooks: {$e->getMessage()}");
        }
    }

    /**
     * Log webhook receipt
     * 
     * @param Shop $shop
     * @param string $topic
     * @param string $payload
     * @param string $hmac
     * @param bool $verified
     * @return WebhookLog
     */
    public static function logWebhook(
        Shop $shop,
        string $topic,
        string $payload,
        string $hmac,
        bool $verified = false
    ): WebhookLog {
        return WebhookLog::create([
            'shop_id' => $shop->id,
            'topic' => $topic,
            'payload' => json_decode($payload, true),
            'hmac' => $hmac,
            'verified' => $verified,
        ]);
    }

    /**
     * Get pending webhooks for processing
     * 
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getPendingWebhooks(int $limit = 10)
    {
        return WebhookLog::where('verified', true)
            ->whereNull('processed_at')
            ->orderBy('created_at')
            ->limit($limit)
            ->get();
    }
}
