# Shopify App Development Guide

Tips, tricks, dan best practices untuk mengembangkan Shopify app dengan Laravel.

## 🛠️ Development Setup

### Generate App Key

```bash
php artisan key:generate
```

### Database Migration

```bash
# Fresh start
php artisan migrate:fresh

# Add specific migration
php artisan make:migration create_orders_table

# Rollback
php artisan migrate:rollback
```

### Queue Setup

```bash
# Create queue tables
php artisan queue:table
php artisan migrate

# Start queue worker
php artisan queue:work database

# In another terminal for logs
php artisan pail --timeout=0
```

## 🧪 Testing Webhooks Locally

### Using ngrok + Queue Worker

```bash
# Terminal 1: Start ngrok
ngrok http 8000

# Terminal 2: Start queue worker
php artisan queue:work database --verbose

# Terminal 3: Start Laravel server
php artisan serve

# Terminal 4: Tail logs
php artisan log:tail
```

### Register Test Webhook

```php
php artisan tinker

$shop = App\Models\Shop::first();
$service = new App\Services\ShopifyApiService($shop);

// Register webhook
$webhook = $service->createWebhook(
    'orders/create',
    'https://your-ngrok-url.ngrok.io/shopify/webhooks'
);

dd($webhook);

// Get webhooks
$webhooks = $service->getWebhooks();
dd($webhooks);
```

### Trigger Test Webhook

```php
// Manually dispatch webhook job for testing
$shop = App\Models\Shop::first();
$testPayload = [
    'id' => 123456,
    'order_number' => 1001,
    'email' => 'test@example.com',
    'total_price' => '99.99',
    'currency' => 'USD',
];

$webhookLog = App\Models\WebhookLog::create([
    'shop_id' => $shop->id,
    'topic' => 'orders/create',
    'payload' => $testPayload,
    'hmac' => 'test-hmac',
    'verified' => true,
]);

App\Jobs\Shopify\ProcessOrderCreatedWebhook::dispatch(
    $shop, 
    $testPayload, 
    $webhookLog
);
```

## 🔍 Debugging

### Tinker Console

```bash
php artisan tinker
```

Useful commands:

```php
// Get shop
$shop = App\Models\Shop::where('shop_domain', 'example.myshopify.com')->first();

// Test API connection
$api = new App\Services\ShopifyApiService($shop);
$info = $api->getShopInfo();
dd($info);

// View webhook logs
App\Models\WebhookLog::where('shop_id', $shop->id)->latest()->first();

// View failed jobs
App\Models\Job::where('status', 'failed')->get();

// Decrypt token
dd(decrypt($shop->access_token));

// Test rate limiter
Illuminate\Support\Facades\RateLimiter::attempt('test', 2, 1);

// Clear cache
Cache::flush();
```

### Database Inspection

```bash
# SQLite
sqlite3 database/database.sqlite

# Inside SQLite:
.tables
.schema shops
SELECT * FROM shops;
SELECT * FROM webhook_logs;
```

### Log Investigation

```bash
# Real-time logs
php artisan log:tail

# Specific log level
php artisan log:tail --level=error
php artisan log:tail --level=warning

# Search logs
grep "order" storage/logs/laravel.log
```

## 🎯 Common Development Tasks

### Add New Webhook Topic

```php
// 1. Add to config/shopify.php
'webhooks' => [
    'topics' => [
        'orders/create',
        'products/create',  // New
        'customers/create',  // New
    ],
],

// 2. Create job
php artisan make:job ProcessProductCreatedWebhook

// 3. Update WebhookController::dispatchWebhookJob()
'products/create' => ProcessProductCreatedWebhook::dispatch(...),

// 4. Register webhooks
ShopifyWebhookService::registerWebhooks($shop);
```

### Add New API endpoint

```php
// 1. Create controller
php artisan make:controller ShopifyProductController

// 2. Add to routes/shopify.php
Route::apiResource('products', ShopifyProductController::class);

// 3. Implement methods
public function index(Shop $shop) { ... }

// 4. Test
GET http://localhost:8000/api/shops/1/products
```

### Handle Pagination

```php
// Shopify uses cursor-based pagination
$products = $api->getProducts(['limit' => 250, 'after' => 'cursor']);

// DIY pagination
$allProducts = [];
$query = ['limit' => 250];

while (true) {
    $response = $api->getProducts($query);
    $allProducts = array_merge($allProducts, $response['products'] ?? []);
    
    // Check if more pages
    if (empty($response['products']) || count($response['products']) < 250) {
        break;
    }
    
    // Get cursor for next page
    $lastProduct = end($response['products']);
    $query['after'] = $lastProduct['id'];
}

return $allProducts;
```

### Batch Processing

```php
// Process large datasets
$products = $api->getProducts(['limit' => 250]);

foreach(array_chunk($products['products'], 100) as $batch) {
    // Process 100 at a time
    foreach($batch as $product) {
        // Store or process product
    }
}
```

## 🔐 Security Tips

### Validate User Input

```php
$validated = $request->validate([
    'title' => 'required|string|max:255',
    'price' => 'required|numeric|min:0',
    'tags' => 'nullable|array',
    'tags.*' => 'string|max:50',
]);
```

### Protect Sensitive Routes

```php
// Require authentication
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('products', ShopifyProductController::class);
});

// Verify shop ownership
auth()->user()->cant('view-shop', $shop);
```

### Encrypt Sensitive Data

```php
// Built-in for access_token via Shop model mutator
$shop->access_token = $token; // Auto encrypted
$shop->save();

$decrypted = $shop->access_token; // Auto decrypted when accessed
```

### Rate Limiting (Beyond Shopify)

```php
// Per user
Route::middleware('throttle:60,1')->group(function () {
    Route::apiResource('products', ShopifyProductController::class);
});
```

## ♻️ Error Handling Patterns

### Graceful Degradation

```php
try {
    $products = $api->getProducts();
} catch (\Exception $e) {
    Log::warning("Failed to sync products: {$e->getMessage()}");
    // Return cached data or empty array
    return Cache::get('products', []);
}
```

### Retry Logic

```php
// Implemented in ShopifyClient automatically
// For custom retry:
$maxAttempts = 3;
$attempt = 0;

while ($attempt < $maxAttempts) {
    try {
        return $api->getProducts();
    } catch (\Exception $e) {
        $attempt++;
        if ($attempt >= $maxAttempts) throw $e;
        sleep(2 ** $attempt); // Exponential backoff
    }
}
```

### Queue Job Failures

```php
// Get failed jobs
php artisan queue:failed

// View details
php artisan queue:failed --id=uuid

// Retry specific job
php artisan queue:retry uuid

// Retry all
php artisan queue:retry all

// Forget job
php artisan queue:forget uuid
```

## 📈 Performance Optimization

### Database Queries

```php
// Bad: N+1 queries
foreach(Shop::all() as $shop) {
    echo $shop->webhookLogs->count(); // Query for each shop
}

// Good: Eager load
foreach(Shop::with('webhookLogs')->get() as $shop) {
    echo $shop->webhookLogs->count(); // Single query
}
```

### Caching

```php
// Cache frequently accessed data
$products = Cache::remember(
    "shop.{$shop->id}.products",
    3600, // 1 hour
    function () use ($api) {
        return $api->getProducts(['limit' => 250]);
    }
);

// Invalidate cache when updated
Cache::forget("shop.{$shop->id}.products");
```

### Query Optimization

```php
// Use indexes
Schema::table('shops', function (Blueprint $table) {
    $table->index('shop_domain');
    $table->index('installed_at');
});

// Only select needed columns
Shop::select('id', 'shop_domain', 'scopes')->get();

// Limit results
WebhookLog::latest()->limit(100)->get();
```

## 🧪 Unit Testing

### Create Test

```bash
php artisan make:test ShopifyApiServiceTest
```

### Example Test

```php
use PHPUnit\Framework\TestCase;
use App\Services\ShopifyApiService;
use App\Models\Shop;

class ShopifyApiServiceTest extends TestCase
{
    public function test_can_get_products()
    {
        $shop = Shop::factory()->create();
        $service = new ShopifyApiService($shop);
        
        // Mock API response
        $response = $service->getProducts(['limit' => 10]);
        
        $this->assertIsArray($response);
        $this->assertArrayHasKey('products', $response);
    }
}
```

### Run Tests

```bash
# All tests
php artisan test

# Specific test
php artisan test tests/Unit/ShopifyApiServiceTest.php

# With coverage
php artisan test --coverage
```

## 🚀 Useful Commands

```bash
# Artisan commands
php artisan list
php artisan make:model Shop
php artisan make:controller ShopController
php artisan make:job ProcessWebhook
php artisan make:middleware VerifyShopify
php artisan make:migration create_shops_table
php artisan make:seeder ShopsSeeder

# Database
php artisan migrate
php artisan migrate:refresh
php artisan db:seed
php artisan tinker

# Queue
php artisan queue:work
php artisan queue:listen
php artisan queue:failed
php artisan queue:retry-dead-letter

# Cache
php artisan cache:clear
php artisan cache:forget key
php artisan cache:table

# Logs
php artisan log:tail
php artisan storage:link

# Optimization
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

## 📚 Resources

- [Shopify API Reference](https://shopify.dev/api)
- [Laravel Documentation](https://laravel.com/docs)
- [ngrok Documentation](https://ngrok.com/docs)

## 💡 Tips & Tricks

### 1. Use Database Transactions for Critical Operations

```php
DB::transaction(function () {
    $shop->update(['access_token' => $token]);
    ShopifyWebhookService::registerWebhooks($shop);
    // Rollback both if any error
});
```

### 2. Queue Jobs for Long Operations

```php
// Don't do this in request:
foreach ($products as $product) {
    // Heavy processing
}

// Do this instead:
foreach ($products as $product) {
    ProcessProductJob::dispatch($product);
}
```

### 3. Monitor Webhook Logs

```php
// Setup daily report
php artisan schedule:work

// Add to schedule:
$schedule->call(function () {
    $failed = WebhookLog::where('processed_at', null)
        ->where('created_at', '<', now()->subHours(24))
        ->count();
    
    if ($failed > 0) {
        // Alert admin
    }
})->daily();
```

### 4. Use Sync vs Async Processing

```php
// Sync: Immediate response needed
$order = $api->getOrder($id);
return response()->json($order);

// Async: Long operation
ProcessOrderJob::dispatch($order);
return response()->json(['status' => 'processing']);
```

---

**Last Updated:** February 2025
**Laravel Version:** 12.0+
**PHP Version:** 8.2+
