<?php

namespace App\Services\Shopify;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Exception;

/**
 * Shopify API Client
 * 
 * Handles HTTP communication with Shopify API
 * Implements rate limiting, retries, and error handling
 * 
 * @package App\Services\Shopify
 */
class ShopifyClient
{
    protected Client $client;
    protected string $shopDomain;
    protected string $accessToken;
    protected string $apiVersion;

   
    public function __construct(string $shopDomain, string $accessToken)
    {
        $this->shopDomain = $shopDomain;
        $this->accessToken = decrypt($accessToken);
        $this->apiVersion = config('shopify.api_version');
        $this->client = new Client([
            'timeout' => config('shopify.api.timeout', 30),
        ]);
    }

    /**
     * Get the base URL for API requests
     */
    protected function baseUrl(): string
    {
        return "https://{$this->shopDomain}/admin/api/{$this->apiVersion}";
    }

    /**
     * Get request headers
     */
    protected function headers(): array
    {
        return [
            'X-Shopify-Access-Token' => $this->accessToken,
            'Content-Type' => 'application/json',
        ];
    }

    /**
     * Make a GET request
     * 
     * @param string $endpoint API endpoint
     * @param array $query Query parameters
     * @return array Response data
     * @throws Exception
     */
    public function get(string $endpoint, array $query = []): array
    {
        return $this->request('GET', $endpoint, query: $query);
    }

    /**
     * Make a POST request
     * 
     * @param string $endpoint API endpoint
     * @param array $data Request body
     * @return array Response data
     * @throws Exception
     */
    public function post(string $endpoint, array $data = []): array
    {
        return $this->request('POST', $endpoint, data: $data);
    }

    /**
     * Make a PUT request
     * 
     * @param string $endpoint API endpoint
     * @param array $data Request body
     * @return array Response data
     * @throws Exception
     */
    public function put(string $endpoint, array $data = []): array
    {
        return $this->request('PUT', $endpoint, data: $data);
    }

    /**
     * Make a DELETE request
     * 
     * @param string $endpoint API endpoint
     * @return array Response data
     * @throws Exception
     */
    public function delete(string $endpoint): array
    {
        return $this->request('DELETE', $endpoint);
    }

    /**
     * Make HTTP request with rate limiting and retries
     * 
     * @param string $method HTTP method
     * @param string $endpoint API endpoint
     * @param array $data Request body
     * @param array $query Query parameters
     * @return array Response data
     * @throws Exception
     */
    protected function request(
        string $method,
        string $endpoint,
        array $data = [],
        array $query = []
    ): array {
        // Apply rate limiting
        $key = "shopify_{$this->shopDomain}_api";
        $maxRequests = config('shopify.rate_limiting.requests_per_second', 2);
        
        if (RateLimiter::tooManyAttempts($key, $maxRequests)) {
            Log::warning("Rate limit exceeded for shop: {$this->shopDomain}");
            throw new Exception('Rate limit exceeded. Please try again later.');
        }
        
        RateLimiter::hit($key, 60); // 60 second decay

        $url = $this->baseUrl() . '/' . ltrim($endpoint, '/') . '.json';
        $attempts = 0;
        $maxAttempts = config('shopify.api.retry_attempts', 3);

        while ($attempts < $maxAttempts) {
            try {
                $options = [
                    'headers' => $this->headers(),
                ];

                if (!empty($query)) {
                    $options['query'] = $query;
                }

                if (!empty($data)) {
                    $options['json'] = $data;
                }

                $response = $this->client->request($method, $url, $options);
                $statusCode = $response->getStatusCode();
                $body = (string) $response->getBody();

                // Log API call limits from response headers
                $this->logApiCallLimits($response);

                // Check for rate limit
                if ($statusCode === 429) {
                    $retryAfter = (int) ($response->getHeader('Retry-After')[0] ?? 60);
                    Log::warning(
                        "API rate limit hit for {$this->shopDomain}. Retry after {$retryAfter}s"
                    );
                    sleep($retryAfter);
                    $attempts++;
                    continue;
                }

                return json_decode($body, true) ?? [];
            } catch (GuzzleException $e) {
                $attempts++;
                $retryDelay = config('shopify.api.retry_delay', 1000);
                
                if ($attempts < $maxAttempts) {
                    Log::warning(
                        "Shopify API request failed (attempt {$attempts}/{$maxAttempts}): {$e->getMessage()}"
                    );
                    usleep($retryDelay * 1000); // Convert ms to microseconds
                    continue;
                }

                Log::error("Shopify API error after {$maxAttempts} attempts: {$e->getMessage()}");
                throw new Exception("API request failed: {$e->getMessage()}", 0, $e);
            }
        }

        throw new Exception("Max retry attempts reached for {$endpoint}");
    }

    /**
     * Log API call limits from response headers
     * 
     * Updates rate limiting information based on Shopify headers
     */
    protected function logApiCallLimits($response): void
    {
        try {
            $callLimitHeader = $response->getHeader('X-Shopify-Shop-Api-Call-Limit')[0] ?? null;
            if ($callLimitHeader) {
                [$current, $limit] = explode('/', $callLimitHeader);
                $percentage = (int) ($current / $limit * 100);
                
                if ($percentage > 80) {
                    Log::warning(
                        "Shopify API usage high: {$current}/{$limit} ({$percentage}%)",
                        ['shop' => $this->shopDomain]
                    );
                }
            }
        } catch (\Exception $e) {
            Log::debug("Could not parse API limit header: {$e->getMessage()}");
        }
    }
}
