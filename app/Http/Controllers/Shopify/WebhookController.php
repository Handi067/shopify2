<?php

namespace App\Http\Controllers\Shopify;

use App\Http\Controllers\Controller;
use App\Jobs\Shopify\ProcessAppUninstalledWebhook;
use App\Jobs\Shopify\ProcessOrderCreatedWebhook;
use App\Models\Shop;
use App\Models\WebhookLog;
use App\Services\ShopifyOAuthService;
use App\Services\Shopify\ShopifyWebhookService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

/**
 * Shopify Webhook Controller
 * 
 * Receives and processes webhooks from Shopify
 * All webhooks are verified for authenticity before processing
 * 
 * @package App\Http\Controllers\Shopify
 */
class WebhookController extends Controller
{
    /**
     * Handle incoming webhook from Shopify
     * 
     * POST /api/webhooks/shopify
     * 
     * Required headers:
     * - X-Shopify-Hmac-Sha256: HMAC signature
     * - X-Shopify-Shop-Id: Shop ID
     * - X-Shopify-Webhook-Id: Webhook ID
     * - X-Shopify-Topic: Webhook topic (e.g., orders/create)
     */
    public function handle(Request $request)
    {
        try {
            // Get headers
            $shopId = $request->header('X-Shopify-Shop-Id');
            $topic = $request->header('X-Shopify-Topic');
            $hmac = $request->header('X-Shopify-Hmac-Sha256');

            Log::info("Webhook received", [
                'shop_id' => $shopId,
                'topic' => $topic,
            ]);

            // Find shop by Shopify shop ID
            $shop = Shop::where(DB::raw('CAST(JSON_EXTRACT(data, "$.id") as UNSIGNED)'), $shopId)
                ->first();

            if (!$shop) {
                Log::warning("Webhook received for unknown shop", ['shop_id' => $shopId]);
                return response()->json(['error' => 'Shop not found'], 404);
            }

            // Verify HMAC signature
            $payload = $request->getContent();
            $isValid = ShopifyOAuthService::validateWebhookHmac($payload, $hmac);

            // Log webhook
            $webhookLog = ShopifyWebhookService::logWebhook(
                $shop,
                $topic,
                $payload,
                $hmac,
                $isValid
            );

            if (!$isValid) {
                Log::warning("Webhook verification failed", [
                    'shop_id' => $shopId,
                    'topic' => $topic,
                ]);
                return response()->json(
                    ['error' => 'Invalid signature'],
                    401
                );
            }

            // Get payload data
            $data = $request->json()->all();

            // Dispatch appropriate job based on topic
            $this->dispatchWebhookJob($shop, $topic, $data, $webhookLog);

            Log::info("Webhook processed", [
                'shop_id' => $shopId,
                'topic' => $topic,
                'webhook_log_id' => $webhookLog->id,
            ]);

            return response()->json(['success' => true], 200);
        } catch (\Exception $e) {
            Log::error("Webhook error: {$e->getMessage()}", [
                'shop_id' => $request->header('X-Shopify-Shop-Id'),
                'topic' => $request->header('X-Shopify-Topic'),
            ]);

            return response()->json(
                ['error' => 'Internal server error'],
                500
            );
        }
    }

    /**
     * Dispatch webhook to appropriate job handler
     * 
     * @param Shop $shop
     * @param string $topic Webhook topic
     * @param array $data Webhook payload
     * @param WebhookLog $webhookLog
     */
    protected function dispatchWebhookJob(
        Shop $shop,
        string $topic,
        array $data,
        WebhookLog $webhookLog
    ): void {
        match ($topic) {
            'orders/create' => ProcessOrderCreatedWebhook::dispatch($shop, $data, $webhookLog),
            'orders/updated' => ProcessOrderCreatedWebhook::dispatch($shop, $data, $webhookLog),
            'app/uninstalled' => ProcessAppUninstalledWebhook::dispatch($shop, $data, $webhookLog),
            default => Log::warning("Unhandled webhook topic: {$topic}"),
        };
    }
}
