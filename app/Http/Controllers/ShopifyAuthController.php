<?php

namespace App\Http\Controllers;

use App\Services\ShopifyOAuthService;
use App\Services\Shopify\ShopifyWebhookService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;


class ShopifyAuthController extends Controller
{
    protected ShopifyOAuthService $oauthService;

    public function __construct(ShopifyOAuthService $oauthService)
    {
        $this->oauthService = $oauthService;
    }

  
    public function install(Request $request)
    {
        try {
            $shopDomain = $request->query('shop');

            if (!$shopDomain) {
                return response()->json(
                    ['error' => 'Shop domain is required. Use ?shop=yourshop.myshopify.com'],
                    400
                );
            }

            // Get authorization URL
            $auth = $this->oauthService->getAuthorizationUrl($shopDomain);

            Log::info("OAuth installation initiated", ['shop' => $shopDomain]);

            // Redirect to Shopify authorization endpoint
            return redirect($auth['url']);
        } catch (\Exception $e) {
            Log::error("OAuth install error: {$e->getMessage()}", [
                'shop' => $request->query('shop'),
            ]);

            return response()->json(
                ['error' => 'Failed to initiate installation: ' . $e->getMessage()],
                500
            );
        }
    }

    /**
     * Handle OAuth callback from Shopify
     * 
     * GET /shopify/auth/callback?code=...&shop=...&state=...
     */
    public function callback(Request $request)
    {
        try {
            $shopDomain = $request->query('shop');
            $code = $request->query('code');
            $state = $request->query('state');

            // Validate required parameters
            if (!$shopDomain || !$code || !$state) {
                return response()->json(
                    ['error' => 'Missing required parameters'],
                    400
                );
            }

            Log::info("OAuth callback received", ['shop' => $shopDomain]);

            // Exchange code for access token
            $accessToken = $this->oauthService->exchangeCodeForToken(
                $shopDomain,
                $code,
                $state
            );

            if (!$accessToken) {
                throw new \Exception('Failed to obtain access token');
            }

            // Store shop in database
            $shop = $this->oauthService->storeShop(
                $shopDomain,
                $accessToken,
                config('shopify.oauth.scopes', [])
            );

            // Register webhooks for this shop
            ShopifyWebhookService::registerWebhooks($shop);

            Log::info("Shop installed successfully", ['shop' => $shopDomain, 'shop_id' => $shop->id]);

            // Redirect to dashboard or success page
            return redirect("/shopify/shops/{$shop->id}/dashboard")
                ->with('success', 'App installed successfully!');
        } catch (\Exception $e) {
            Log::error("OAuth callback error: {$e->getMessage()}", [
                'shop' => $request->query('shop'),
                'error' => $e->getMessage(),
            ]);

            return response()->json(
                ['error' => 'Installation failed: ' . $e->getMessage()],
                500
            );
        }
    }
}
