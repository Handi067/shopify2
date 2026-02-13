# Shopify App - Laravel 12.0 Production-Ready

Complete, production-ready Shopify application built with Laravel 12.0+, PHP 8.2+ dengan arsitektur clean, modular, dan scalable.

## ✨ Features

- ✅ **Complete OAuth 2.0 Flow** - Secure Shopify installation
- ✅ **Multi-tenant Architecture** - Each shop has isolated token
- ✅ **Encrypted Access Tokens** - Security best practices
- ✅ **HMAC Signature Verification** - Validate all webhooks
- ✅ **Queue-based Webhook Processing** - Async with retries
- ✅ **Rate Limiting** - Client-side Shopify API rate limiting
- ✅ **Error Handling & Logging** - Production-grade error management
- ✅ **Service Layer Pattern** - Clean separation of concerns
- ✅ **RESTful API** - Products, Orders endpoints
- ✅ **Database Migrations** - Shops and Webhook logs
- ✅ **Production Ready** - Deploy to Railway easily
- ✅ **Comprehensive Documentation** - Setup, API, Dev guides

## 🏗️ Architecture

```
app/
├── Http/Controllers/           # Request handlers
│   ├── ShopifyAuthController.php      # OAuth flow
│   ├── ShopifyProductController.php   # Product API
│   ├── ShopifyOrderController.php     # Order API
│   └── Shopify/
│       └── WebhookController.php      # Webhook receiver
├── Http/Middleware/
│   └── VerifyShopifyWebhookSignature.php  # HMAC verification
├── Models/
│   ├── Shop.php                # Shopify store model
│   └── WebhookLog.php          # Webhook audit trail
├── Services/
│   ├── ShopifyOAuthService.php        # OAuth handler
│   ├── ShopifyApiService.php          # High-level API
│   └── Shopify/
│       ├── ShopifyClient.php          # HTTP wrapper
│       └── ShopifyWebhookService.php  # Webhook management
└── Jobs/Shopify/
    ├── ProcessOrderCreatedWebhook.php
    └── ProcessAppUninstalledWebhook.php
```

## 🚀 Quick Start

### 1. Installation

```bash
git clone <repo>
cd my-app
composer install
npm install
php artisan key:generate
```

### 2. Configuration

```bash
cp .env.example .env
# Edit .env dengan Shopify credentials
```

### 3. Database

```bash
php artisan migrate
```

### 4. Start Development

```bash
# Terminal 1: Web server
php artisan serve

# Terminal 2: Queue worker
php artisan queue:work database

# Terminal 3: Logs
php artisan log:tail
```

### 5. Install on Shop

```
https://[yourshop].myshopify.com/admin/apps/install?api_client_id=YOUR_API_KEY
```

📖 See [SHOPIFY-SETUP.md](./SHOPIFY-SETUP.md) for detailed setup.

## 📚 Documentation

| File | Content |
|------|---------|
| [SHOPIFY-SETUP.md](./SHOPIFY-SETUP.md) | Installation, ngrok, webhook testing |
| [SHOPIFY-API.md](./SHOPIFY-API.md) | API endpoints, models, examples |
| [SHOPIFY-DEV.md](./SHOPIFY-DEV.md) | Development tips, debugging, testing |
| [SHOPIFY-DEPLOY.md](./SHOPIFY-DEPLOY.md) | Railway deployment, production checklist |

## 🔑 Key Components

### OAuth Service

```php
use App\Services\ShopifyOAuthService;

$oauth = new ShopifyOAuthService();
$auth = $oauth->getAuthorizationUrl('example.myshopify.com');
// Returns: ['url' => 'https://...', 'nonce' => '...']
```

### Shopify API Service

```php
use App\Services\ShopifyApiService;

$api = new ShopifyApiService($shop);
$products = $api->getProducts(['limit' => 50]);
$api->createProduct(['title' => 'New Product', ...]);
$api->updateProduct($id, [...]);
$api->deleteProduct($id);
```

### Webhook Handling

```php
// Automatic HMAC verification
// Queue-based processing with retries
// Webhook logs for debugging

// Register webhooks
ShopifyWebhookService::registerWebhooks($shop);

// Check logs
WebhookLog::where('verified', true)
    ->whereNull('processed_at')
    ->get();
```

## 🔐 Security

- **Encrypted Tokens**: Access tokens encrypted in database using Laravel encryption
- **HMAC Verification**: All webhooks verified with X-Shopify-Hmac-Sha256
- **CSRF Protection**: OAuth flow uses nonce for CSRF token
- **Rate Limiting**: Client-side rate limiting to prevent API limit
- **No Secrets in Logs**: Sensitive data never logged
- **Use HTTPS**: Required for production

## 📋 Database Schema

### shops table
```sql
id, shop_domain, access_token (encrypted), scopes (json),
installed_at, uninstalled_at, timestamps
```

### webhook_logs table
```sql
id, shop_id, topic, payload (json), hmac, verified,
processed_at, error, timestamps
```

## 🛣️ Routes

### OAuth
```
GET  /shopify/auth/install?shop=example.myshopify.com
GET  /shopify/auth/callback
```

### Webhooks (Shopify → App)
```
POST /shopify/webhooks
     [HMAC verified, async processing]
```

### API (App → Shopify)
```
GET    /api/shops/{shop}/products
POST   /api/shops/{shop}/products
GET    /api/shops/{shop}/products/{id}
PUT    /api/shops/{shop}/products/{id}
DELETE /api/shops/{shop}/products/{id}

GET    /api/shops/{shop}/orders
GET    /api/shops/{shop}/orders/{id}
```

## ⚙️ Configuration

All config via environment variables (12-factor app):

```env
# Shopify
SHOPIFY_API_KEY=xxx
SHOPIFY_API_SECRET=xxx
SHOPIFY_API_VERSION=2024-10
SHOPIFY_SCOPES=write_products,read_products,...
SHOPIFY_REDIRECT_URI=https://yourapp.com/shopify/auth/callback

# Queue
QUEUE_CONNECTION=database

# Database
DB_CONNECTION=sqlite

# Caching
CACHE_STORE=database
```

## 🧪 Testing Webhooks Locally

```bash
# 1. Start ngrok
ngrok http 8000

# 2. Update .env
APP_URL=https://xxx.ngrok.io
SHOPIFY_REDIRECT_URI=https://xxx.ngrok.io/shopify/auth/callback

# 3. Start queue worker
php artisan queue:work database

# 4. Install app on test shop
# 5. Create order in shop to trigger webhook
# 6. Check queue processing and logs
```

## 📊 Monitoring

Check webhook processing:
```php
php artisan tinker

// View logs
WebhookLog::latest()->first();

// Failed jobs
App\Models\Job::where('status', 'failed')->get();

// Logs
tail -f storage/logs/laravel.log
```

## 🚀 Deployment (Railway)

1. Push to GitHub
2. Create project on Railway
3. Add PostgreSQL (auto-setup)
4. Set environment variables
5. Deploy

See [SHOPIFY-DEPLOY.md](./SHOPIFY-DEPLOY.md) for full guide.

Cost estimate: ~$20-30/month (includes $5 free credits)

## 🛠️ Tech Stack

- **Framework**: Laravel 12.0
- **Language**: PHP 8.2+
- **Database**: SQLite (dev), PostgreSQL (prod)
- **Queue**: Database queue (can upgrade to Redis)
- **Frontend**: Vite + Tailwind CSS
- **API**: REST with proper status codes
- **Testing**: PHPUnit
- **Deployment**: Railway.app

## 📦 Dependencies

```json
{
  "require": {
    "php": "^8.2",
    "laravel/framework": "^12.0",
    "guzzlehttp/guzzle": "^7.8"
  }
}
```

## 🐛 Troubleshooting

| Issue | Solution |
|-------|----------|
| OAuth redirect loop | Check SHOPIFY_REDIRECT_URI matches exactly |
| Webhooks not received | Verify ngrok running, check APP_URL |
| Queue not processing | Start worker: `php artisan queue:work database` |
| API rate limited | Reduce SHOPIFY_REQUESTS_PER_SECOND in .env |
| Token error | Check token encrypted properly, not expired |

## 📖 Learning Resources

- [Shopify API Docs](https://shopify.dev/api)
- [Laravel Documentation](https://laravel.com/docs)
- [ngrok Guide](https://ngrok.com/docs)
- [Shopify Webhook Events](https://shopify.dev/api/admin-rest/2024-10/resources/webhook)

## 🎯 What's Implemented

✅ OAuth 2.0 Installation
✅ HMAC Signature Verification
✅ Multi-tenant Shop Support
✅ Encrypted Token Storage
✅ Webhook Queue Processing
✅ Rate Limiting
✅ Products API
✅ Orders API
✅ Error Handling & Logging
✅ Database Migrations
✅ Production Deployment
✅ Comprehensive Documentation

## 🔄 What You Can Add

- Customer API endpoints
- Inventory management
- Order fulfillment
- Billing/Subscription API
- GraphQL API support
- Admin UI dashboard
- Email notifications
- Analytics tracking
- Bulk operations
- Webhooks for other topics

## 📝 Code Examples

### Handle Order Webhook

```php
// app/Jobs/Shopify/ProcessOrderCreatedWebhook.php
public function handle(): void
{
    Order::create([
        'shop_id' => $this->shop->id,
        'shopify_id' => $this->payload['id'],
        'customer_email' => $this->payload['email'],
        'total_price' => $this->payload['total_price'],
    ]);
    
    // Send notification, sync to external system, etc.
    
    $this->webhookLog->markAsProcessed();
}
```

### Fetch Products API

```php
$service = new ShopifyApiService($shop);
$response = $service->getProducts(['limit' => 10]);
$products = $response['products'];

foreach ($products as $product) {
    echo "{$product['title']}: \${$product['price']}\n";
}
```

## 📄 License

MIT License - See LICENSE file

## 👨‍💻 Author

Built with ❤️ using Laravel & Shopify API

---

**Last Updated**: February 2025
**Laravel**: 12.0+
**PHP**: 8.2+
**Status**: Production Ready ✅

### Quick Links
- [Setup Guide →](./SHOPIFY-SETUP.md)
- [API Reference →](./SHOPIFY-API.md)
- [Dev Guide →](./SHOPIFY-DEV.md)
- [Deployment →](./SHOPIFY-DEPLOY.md)
