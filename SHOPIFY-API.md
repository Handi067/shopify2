# Shopify App API Reference

Complete API documentation untuk Shopify Laravel App.

## 🔐 Authentication

### OAuth (Server-to-Server)

```bash
GET /shopify/auth/install?shop=example.myshopify.com
```

Redirects to Shopify login for authorization.

### API Calls (Authenticated)

Semua API calls memerlukan authenticated user dan valid shop:

```php
// Using authenticated user
Auth::user(); // Laravel user model

// Passing shop in route parameter
GET /api/shops/{shop}/products
```

## 📦 Products API

### Get All Products

```http
GET /api/shops/{shop}/products?limit=50

Response:
{
  "products": [
    {
      "id": 123456,
      "title": "Product Name",
      "handle": "product-name",
      "body_html": "Description",
      "vendor": "Vendor",
      "product_type": "Type",
      "tags": ["tag1", "tag2"],
      ...
    }
  ]
}
```

### Get Single Product

```http
GET /api/shops/{shop}/products/{productId}

Response:
{
  "product": {
    "id": 123456,
    "title": "Product Name",
    ...
  }
}
```

### Create Product

```http
POST /api/shops/{shop}/products

{
  "title": "New Product",
  "body_html": "<p>Product description</p>",
  "vendor": "My Vendor",
  "product_type": "Clothing",
  "tags": "tag1, tag2"
}

Response:
{
  "product": {
    "id": 123456,
    "title": "New Product",
    ...
  }
}
Status: 201 Created
```

### Update Product

```http
PUT /api/shops/{shop}/products/{productId}

{
  "title": "Updated Title",
  "body_html": "<p>New description</p>",
  "vendor": "New Vendor"
}

Response:
{
  "product": {
    "id": 123456,
    "title": "Updated Title",
    ...
  }
}
```

### Delete Product

```http
DELETE /api/shops/{shop}/products/{productId}

Response:
{
  "success": true
}
Status: 200 OK
```

## 📋 Orders API

### Get All Orders

```http
GET /api/shops/{shop}/orders

Response:
{
  "orders": [
    {
      "id": 987654,
      "order_number": 1001,
      "customer": { ... },
      "line_items": [ ... ],
      "total_price": "99.99",
      "currency": "USD",
      "status": "fulfilled",
      "financial_status": "paid",
      ...
    }
  ]
}
```

### Get Single Order

```http
GET /api/shops/{shop}/orders/{orderId}

Response:
{
  "order": {
    "id": 987654,
    "order_number": 1001,
    ...
  }
}
```

## 🔔 Webhooks

### Webhook Endpoint

```http
POST /shopify/webhooks

Headers:
  X-Shopify-Hmac-Sha256: [HMAC signature]
  X-Shopify-Shop-Id: 123456789
  X-Shopify-Webhook-Id: webhook-12345
  X-Shopify-Topic: orders/create
  Content-Type: application/json

Body (example orders/create):
{
  "id": 987654,
  "email": "customer@example.com",
  "created_at": "2024-01-15T10:30:00-05:00",
  "updated_at": "2024-01-15T10:30:00-05:00",
  "order_number": 1001,
  "line_items": [ ... ],
  "total_price": "99.99",
  ...
}
```

### Supported Webhook Topics

```
orders/create    - New order created
orders/updated   - Order updated
app/uninstalled  - App uninstalled from shop
```

### Webhook Processing

Webhooks diproses via Laravel Queue:

```php
// Queue job di background
ProcessOrderCreatedWebhook::dispatch($shop, $payload, $webhookLog);

// Retry otomatis jika gagal (max 3 kali)
// Log tersimpan di webhook_logs table untuk debugging
```

### Webhook Verification

Shopify mengirim HMAC signature untuk verifikasi:

```php
// Middleware otomatis verify
VerifyShopifyWebhookSignature::class

// Manual verification
ShopifyOAuthService::validateWebhookHmac($payload, $hmacHeader);
```

## 🛠️ Service Layer Usage

### ShopifyApiService

```php
use App\Services\ShopifyApiService;
use App\Models\Shop;

$shop = Shop::find(1);
$api = new ShopifyApiService($shop);

// Get all products
$response = $api->getProducts(['limit' => 100]);

// Get single product
$product = $api->getProduct('123456');

// Create product
$api->createProduct([
    'title' => 'My Product',
    'body_html' => 'Description',
]);

// Update product
$api->updateProduct('123456', [
    'title' => 'Updated Title',
]);

// Delete product
$api->deleteProduct('123456');
```

### ShopifyClient (Low-level)

```php
use App\Services\Shopify\ShopifyClient;

$client = new ShopifyClient($shop->shop_domain, $shop->access_token);

// GET request
$response = $client->get('products', ['limit' => 250]);

// POST request
$response = $client->post('products', ['product' => [...]]);

// PUT request
$response = $client->put('products/123456', ['product' => [...]]);

// DELETE request
$response = $client->delete('products/123456');
```

### ShopifyWebhookService

```php
use App\Services\Shopify\ShopifyWebhookService;

// Register webhooks untuk shop
ShopifyWebhookService::registerWebhooks($shop);

// Unregister webhooks
ShopifyWebhookService::unregisterWebhooks($shop);

// Log webhook
$log = ShopifyWebhookService::logWebhook(
    $shop, 
    'orders/create', 
    $payload, 
    $hmac,
    $isVerified
);
```

## 💾 Models

### Shop

```php
use App\Models\Shop;

$shop = Shop::where('shop_domain', 'example.myshopify.com')->first();

// Access token (automatically decrypted)
$token = $shop->access_token;

// Check if installed
$shop->isInstalled(); // true/false

// Relationships
$shop->webhookLogs();

// Attributes
$shop->shop_domain        // 'example.myshopify.com'
$shop->scopes             // ['write_products', 'read_products', ...]
$shop->installed_at       // DateTime
$shop->uninstalled_at     // DateTime or null
```

### WebhookLog

```php
use App\Models\WebhookLog;

$log = WebhookLog::where('verified', true)
    ->whereNull('processed_at')
    ->get();

// Mark as processed
$log->markAsProcessed();

// Mark with error
$log->markAsProcessed('Error message');

// Attributes
$log->shop_id       // FK to shops
$log->topic         // 'orders/create'
$log->payload       // JSON data
$log->hmac          // Signature
$log->verified      // true/false
$log->processed_at  // DateTime or null
$log->error         // Error message or null
```

## 🔄 Rate Limiting

Shopify membatasi API calls. App mengimplementasikan client-side rate limiting:

```php
// config/shopify.php
'rate_limiting' => [
    'enabled' => true,
    'requests_per_second' => 2,
],
```

### Handling Rate Limits

```php
try {
    $api->getProducts();
} catch (\Exception $e) {
    // Automatically retried 3 times dengan exponential backoff
    // Jika masih gagal, akan throw exception
}
```

### Monitor API Usage

```php
// Check API call limits di logs
// Header: X-Shopify-Shop-Api-Call-Limit: 32/40

// Logs peringatan jika usage > 80%
Log::warning("Shopify API usage high: 32/40 (80%)");
```

## ❌ Error Handling

### Response Codes

```
200 OK              - Success
201 Created         - Resource created
400 Bad Request     - Invalid input
401 Unauthorized    - Missing/invalid auth
403 Forbidden       - Not allowed
404 Not Found       - Resource not found
500 Server Error    - Internal error
```

### Error Response Format

```json
{
  "error": "Human-readable error message",
  "details": {
    "field": ["Error messages"]
  }
}
```

### Example Error Handling

```php
try {
    $service = new ShopifyApiService($shop);
    $products = $service->getProducts();
} catch (\Exception $e) {
    Log::error("Shopify API error: {$e->getMessage()}");
    return response()->json(
        ['error' => $e->getMessage()],
        500
    );
}
```

## 📊 Queued Jobs

### ProcessOrderCreatedWebhook

```php
// Fired when orders/create webhook received
// Automatically retried 3 times if fails
// Logs webhook_log.processed_at when done

// Customize di app/Jobs/Shopify/ProcessOrderCreatedWebhook.php
```

### ProcessAppUninstalledWebhook

```php
// Fired when app/uninstalled webhook received
// Clears access token for security
// Unregisters webhooks

// Customize di app/Jobs/Shopify/ProcessAppUninstalledWebhook.php
```

## 🔍 Testing

### Tinker Console

```bash
php artisan tinker
```

```php
// Get first shop
$shop = App\Models\Shop::first();

// Test API
$api = new App\Services\ShopifyApiService($shop);
$products = $api->getProducts(['limit' => 5]);
dd($products);

// Check webhook logs
App\Models\WebhookLog::latest()->first();

// Simulate webhook
$payload = '{"id": 123456, ...}';
$hmac = base64_encode(hash_hmac('sha256', $payload, config('shopify.api_secret'), true));
```

### API Testing dengan Postman

1. Get access token (dari authenticated Laravel session)
2. Add to Postman Authorization
3. Test endpoints dengan shop ID dari database

## 📝 Examples

### Example 1: Fetch dan Display Products

```php
public function showProducts(Shop $shop)
{
    try {
        $api = new ShopifyApiService($shop);
        $response = $api->getProducts(['limit' => 10]);
        
        return view('products.index', [
            'products' => $response['products'] ?? [],
            'shop' => $shop,
        ]);
    } catch (\Exception $e) {
        return back()->with('error', 'Failed to fetch products');
    }
}
```

### Example 2: Webhook Processor

```php
// Di ProcessOrderCreatedWebhook::handle()
public function handle(): void
{
    // Process order
    Order::create([
        'shop_id' => $this->shop->id,
        'shopify_order_id' => $this->payload['id'],
        'order_number' => $this->payload['order_number'],
        'customer_email' => $this->payload['email'],
        'total_price' => $this->payload['total_price'],
        'data' => $this->payload,
    ]);
    
    // Send notification
    // Sync to external system
    // Etc.
    
    $this->webhookLog->markAsProcessed();
}
```

---

**Last Updated:** February 2025
**API Version:** 2024-10
**Laravel Version:** 12.0+
