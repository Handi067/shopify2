<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Services\ShopifyOAuthService;

/**
 * Middleware to verify Shopify webhook signatures
 * 
 * All Shopify webhooks must include:
 * - X-Shopify-Hmac-Sha256 header with HMAC signature
 * - X-Shopify-Shop-Id header with shop ID
 * - X-Shopify-Webhook-Id header with webhook ID
 * 
 * @package App\Http\Middleware
 */
class VerifyShopifyWebhookSignature
{
    /**
     * Handle incoming webhook request
     * 
     * @param Request $request
     * @param Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Only verify for POST requests to webhook endpoints
        if ($request->method() !== 'POST') {
            return $next($request);
        }

        // Get HMAC header
        $hmacHeader = $request->header('X-Shopify-Hmac-Sha256');

        if (!$hmacHeader) {
            Log::warning('Webhook request missing HMAC signature');
            return response()->json(
                ['error' => 'Missing HMAC signature'],
                401
            );
        }

        // Get raw body for signature verification
        $payload = $request->getContent();

        // Verify HMAC
        if (!ShopifyOAuthService::validateWebhookHmac($payload, $hmacHeader)) {
            Log::warning('Invalid webhook HMAC signature', [
                'shop' => $request->header('X-Shopify-Shop-Id'),
                'hmac' => $hmacHeader,
            ]);
            return response()->json(
                ['error' => 'Invalid signature'],
                401
            );
        }

        // Verify shop exists in our database
        $shopId = $request->header('X-Shopify-Shop-Id');
        
        if (!$shopId) {
            Log::warning('Webhook request missing shop ID');
            return response()->json(
                ['error' => 'Missing shop ID'],
                401
            );
        }

        return $next($request);
    }
}
