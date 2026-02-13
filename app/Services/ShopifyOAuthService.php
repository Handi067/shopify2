<?php

namespace App\Services;

use App\Models\Shop;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Shopify OAuth Service
 * 
 * Handles OAuth 2.0 authorization flow for Shopify
 * Includes HMAC validation and token management
 * 
 * @package App\Services
 */
class ShopifyOAuthService
{
    protected Client $client;
    private const OAUTH_TIMEOUT = 30;

    public function __construct()
    {
        $this->client = new Client(['timeout' => self::OAUTH_TIMEOUT]);
    }

    
    public function getAuthorizationUrl(string $shopDomain): array
    {
        // Normalize shop domain
        $shopDomain = $this->normalizeDomain($shopDomain);

        // Generate CSRF token (nonce)
        $nonce = Str::random(32);

        // Get configured scopes
        $scopes = config('shopify.oauth.scopes', [
            'write_products',
            'read_products',
            'write_orders',
            'read_orders',
        ]);

        $query = [
            'client_id' => config('shopify.api_key'),
            'scope' => implode(',', $scopes),
            'redirect_uri' => config('shopify.oauth.redirect_uri'),
            'state' => $nonce,
        ];

        $url = "https://{$shopDomain}/admin/oauth/authorize?" . http_build_query($query);

        // Store nonce in session for verification
        session([
            'shopify_oauth_nonce' => $nonce,
            'shopify_shop' => $shopDomain,
        ]);

        Log::info("OAuth flow initiated for shop: {$shopDomain}");

        return [
            'url' => $url,
            'nonce' => $nonce,
        ];
    }

    /**
     * Exchange authorization code for access token
     * 
     * @param string $shopDomain Shop domain
     * @param string $code Authorization code from Shopify
     * @param string $state State parameter (should match nonce)
     * @return string|null Access token or null if failed
     * @throws Exception
     */
    public function exchangeCodeForToken(
        string $shopDomain,
        string $code,
        string $state
    ): ?string {
        // Normalize domain
        $shopDomain = $this->normalizeDomain($shopDomain);

        // Verify state matches stored nonce (CSRF protection)
        $storedNonce = session('shopify_oauth_nonce');
        if (!hash_equals($state, $storedNonce ?? '')) {
            Log::warning("CSRF token mismatch for shop: {$shopDomain}");
            throw new Exception('Invalid state parameter. CSRF token mismatch.');
        }

        try {
            $response = $this->client->post("https://{$shopDomain}/admin/oauth/access_token", [
                'json' => [
                    'client_id' => config('shopify.api_key'),
                    'client_secret' => config('shopify.api_secret'),
                    'code' => $code,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (!isset($data['access_token'])) {
                Log::error("No access token returned from Shopify: " . json_encode($data));
                throw new Exception('Failed to obtain access token from Shopify');
            }

            Log::info("Access token obtained for shop: {$shopDomain}");

            return $data['access_token'];
        } catch (GuzzleException $e) {
            Log::error("OAuth token exchange failed: " . $e->getMessage(), [
                'shop' => $shopDomain,
            ]);
            throw new Exception("Failed to exchange code for token: {$e->getMessage()}");
        }
    }

    /**
     * Create or update shop after successful OAuth
     * 
     * @param string $shopDomain Shop domain
     * @param string $accessToken Access token from OAuth
     * @param array $scopes Authorized scopes
     * @return Shop
     */
    public function storeShop(
        string $shopDomain,
        string $accessToken,
        array $scopes = []
    ): Shop {
        $shopDomain = $this->normalizeDomain($shopDomain);

        /**
         * Use updateOrCreate to handle both new and existing shops
         * This ensures we have proper multi-tenancy handling
         */
        $shop = Shop::updateOrCreate(
            ['shop_domain' => $shopDomain],
            [
                'access_token' => $accessToken,
                'scopes' => $scopes ?: config('shopify.oauth.scopes'),
                'installed_at' => now(),
                'uninstalled_at' => null, // Reactivate if was previously uninstalled
            ]
        );

        Log::info("Shop stored/updated: {$shopDomain}", ['shop_id' => $shop->id]);

        return $shop;
    }

    /**
     * Validate shop installation HMAC
     * Used during initial authorization step
     * 
     * @param array $query Query parameters from redirect
     * @param string $hmac HMAC from query string
     * @return bool True if valid
     */
    public static function validateInstallationHmac(array $query, string $hmac): bool
    {
        // Remove hmac from query for verification
        unset($query['hmac']);

        // Sort parameters alphabetically
        ksort($query);

        // Build encoded query string
        $message = collect($query)
            ->map(fn ($value, $key) => "{$key}={$value}")
            ->join('&');

        // Generate HMAC
        $generatedHmac = base64_encode(
            hash_hmac('sha256', $message, config('shopify.api_secret'), true)
        );

        // Use timing-safe comparison
        return hash_equals($generatedHmac, $hmac);
    }

    /**
     * Validate webhook HMAC signature
     * All webhooks must be verified with this
     * 
     * @param string $payload Raw request body (from php://input)
     * @param string $hmacHeader X-Shopify-Hmac-Sha256 header value
     * @return bool True if valid
     */
    public static function validateWebhookHmac(string $payload, string $hmacHeader): bool
    {
        $generatedHmac = base64_encode(
            hash_hmac('sha256', $payload, config('shopify.api_secret'), true)
        );

        return hash_equals($generatedHmac, $hmacHeader);
    }

    
    private function normalizeDomain(string $domain): string
    {
        
        $domain = str_replace(['https://', 'http://'], '', $domain);

        
        if (!str_ends_with($domain, '.myshopify.com')) {
            $domain .= '.myshopify.com';
        }

        return $domain;
    }
}
