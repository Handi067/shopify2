<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Shopify API Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for connecting to Shopify API
    | All sensitive values should be stored in environment variables
    |
    */

    'api_key' => env('SHOPIFY_API_KEY'),
    'api_secret' => env('SHOPIFY_API_SECRET'),
    'api_version' => env('SHOPIFY_API_VERSION', '2024-10'),
    
    /*
    |--------------------------------------------------------------------------
    | OAuth Configuration
    |--------------------------------------------------------------------------
    */
    'oauth' => [
        'scopes' => explode(',', env('SHOPIFY_SCOPES', 'write_products,read_products,write_orders,read_orders')),
        'redirect_uri' => env('SHOPIFY_REDIRECT_URI'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Configuration
    |--------------------------------------------------------------------------
    */
    'webhooks' => [
        'enabled' => env('SHOPIFY_WEBHOOKS_ENABLED', true),
        'topics' => [
            'orders/create',
            'orders/updated',
            'app/uninstalled',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | API Configuration
    |--------------------------------------------------------------------------
    */
    'api' => [
        'timeout' => env('SHOPIFY_API_TIMEOUT', 30),
        'retry_attempts' => env('SHOPIFY_API_RETRY_ATTEMPTS', 3),
        'retry_delay' => env('SHOPIFY_API_RETRY_DELAY', 1000), // milliseconds
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Shopify enforces rate limiting per shop
    | We implement client-side rate limiting to avoid hitting the limit
    |
    */
    'rate_limiting' => [
        'enabled' => env('SHOPIFY_RATE_LIMITING_ENABLED', true),
        'requests_per_second' => env('SHOPIFY_REQUESTS_PER_SECOND', 2),
    ],
];
