# Shopify App Setup Guide

Aplikasi Shopify Laravel production-ready dengan arsitektur clean, modular, dan scalable.

## 📋 Requirements

- Laravel 12.0+
- PHP 8.2+
- Composer
- Node.js 18+ (untuk Vite assets)
- SQLite (atau MySQL/PostgreSQL)
- ngrok (untuk testing webhooks lokal)

## 🚀 Installation

### 1. Clone atau setup project

```bash
cd my-app
```

### 2. Install dependencies

```bash
composer install
npm install
```

### 3. Generate app key

```bash
php artisan key:generate
```

### 4. Copy environment file

```bash
cp .env.example .env
```

### 5. Update .env dengan Shopify credentials

```env
SHOPIFY_API_KEY=your_api_key
SHOPIFY_API_SECRET=your_api_secret
SHOPIFY_API_VERSION=2024-10
SHOPIFY_SCOPES=write_products,read_products,write_orders,read_orders,write_customers,read_customers
SHOPIFY_REDIRECT_URI=http://localhost:8000/shopify/auth/callback

# Queue untuk webhook processing
QUEUE_CONNECTION=database
```

### 6. Run migrations

```bash
php artisan migrate
```

### 7. Start development server

```bash
php artisan serve
```

Aplikasi akan berjalan di `http://localhost:8000`

### 8. Setup Shopify App (di Shopify Partner Dashboard)

1. Go to https://partners.shopify.com
2. Create new app
3. Set install URL: `http://localhost:8000/shopify/auth/install?shop=[example].myshopify.com`
4. Set OAuth redirect: `http://localhost:8000/shopify/auth/callback`
5. Copy API Key dan Secret ke `.env`

## 🔗 OAuth Installation Flow

### For Development (localhost testing)

1. Use ngrok untuk expose localhost:

```bash
ngrok http 8000
```

2. Copy ngrok URL (misal: `https://abcd1234.ngrok.io`)

3. Update .env:

```env
APP_URL=https://abcd1234.ngrok.io
SHOPIFY_REDIRECT_URI=https://abcd1234.ngrok.io/shopify/auth/callback
```

4. Update Shopify app settings di Partner Dashboard

5. Install dari myshopify admin:
   - Buka: `https://[yourshop].myshopify.com/admin/apps/install?api_client_id=YOUR_API_KEY`

### Installation URL Format

```
https://abcd1234.ngrok.io/shopify/auth/install?shop=example.myshopify.com
```

## 🧪 Testing Webhooks Locally

### 1. Start ngrok

```bash
ngrok http 8000
```

### 2. Register webhook endpoint

Gunakan Laravel Tinker:

```bash
php artisan tinker
```

```php
$shop = App\Models\Shop::first();
$service = new App\Services\Shopify\ShopifyApiService($shop);
$service->createWebhook('orders/create', 'https://abcd1234.ngrok.io/shopify/webhooks');
```

### 3. Trigger webhook di Shopify

- Buat order baru di Shopify admin
- Check ngrok dashboard dan Laravel logs

### 4. Queue worker untuk processing webhooks

```bash
php artisan queue:work database
```

Dalam tab terminal terpisah, webhooks akan diproses secara async.

## 📁 Project Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── ShopifyAuthController.php      # OAuth flow
│   │   ├── ShopifyProductController.php   # Product API
│   │   ├── ShopifyOrderController.php     # Order API
│   │   └── Shopify/
│   │       └── WebhookController.php      # Webhook handler
│   └── Middleware/
│       └── VerifyShopifyWebhookSignature.php # HMAC verification
├── Models/
│   ├── Shop.php           # Store dengan encrypted token
│   └── WebhookLog.php     # Log semua webhook untuk debugging
├── Services/
│   ├── ShopifyOAuthService.php           # OAuth flow
│   ├── ShopifyApiService.php             # High-level API
│   └── Shopify/
│       ├── ShopifyClient.php             # HTTP wrapper
│       └── ShopifyWebhookService.php     # Webhook management
└── Jobs/Shopify/
    ├── ProcessOrderCreatedWebhook.php    # Queue job
    └── ProcessAppUninstalledWebhook.php  # Queue job

config/
└── shopify.php            # Shopify configuration

routes/
├── web.php                # Web routes
└── shopify.php            # Shopify OAuth & webhook routes

database/
└── migrations/
    ├── *_create_shops_table.php
    └── *_create_webhook_logs_table.php
```

## 🔐 Security Features

### Access Token Encryption

Access tokens disimpan encrypted di database:

```php
// Automatically encrypted/decrypted via Shop model
$shop = Shop::first();
$token = $shop->access_token; // Auto decrypted
```

### HMAC Verification

Semua webhook diverifikasi menggunakan HMAC-SHA256:

```php
// In VerifyShopifyWebhookSignature middleware
ShopifyOAuthService::validateWebhookHmac($payload, $hmacHeader);
```

### Rate Limiting

Built-in rate limiting untuk mencegah API limit:

```php
// config/shopify.php
'rate_limiting' => [
    'enabled' => true,
    'requests_per_second' => 2,
],
```

### CSRF Protection

OAuth flow memiliki CSRF token (nonce) untuk mencegah attacks:

```php
ShopifyOAuthService::validateInstallationHmac($query, $hmac);
```

## 🛠️ Development Commands

```bash
# Run migrations
php artisan migrate

# Start queue worker untuk webhooks
php artisan queue:work database

# Debugging webhooks
php artisan queue:failed  # Lihat failed jobs
php artisan queue:retry all  # Retry failed jobs

# View logs
php artisan log:tail  # Real-time logs
tail -f storage/logs/laravel.log

# Database
php artisan tinker  # Interactive console
php artisan migrate:fresh --seed  # Reset database
```

## 📚 API Endpoints

### OAuth

```
GET /shopify/auth/install?shop=example.myshopify.com
GET /shopify/auth/callback?code=...&shop=...&state=...
```

### Webhooks (Signed by Shopify)

```
POST /shopify/webhooks
  Headers:
    X-Shopify-Hmac-Sha256: ...
    X-Shopify-Shop-Id: 123456
    X-Shopify-Topic: orders/create
```

### API (Requires Auth)

```
GET    /api/shops/{shop}/products
POST   /api/shops/{shop}/products
GET    /api/shops/{shop}/products/{id}
PUT    /api/shops/{shop}/products/{id}
DELETE /api/shops/{shop}/products/{id}

GET    /api/shops/{shop}/orders
GET    /api/shops/{shop}/orders/{id}
```

## 🐛 Troubleshooting

### OAuth redirect loop

- Check `SHOPIFY_REDIRECT_URI` di .env
- Pastikan URL keduanya exact match (dengan/tanpa trailing slash)
- Clear cache: `php artisan config:cache`

### Webhook tidak diterima

- Check ngrok running dan URL correct
- Verify HMAC di logs
- Check queue worker running: `php artisan queue:work`
- Review webhook log: `WebhookLog::latest()->get()`

### Rate limited

- Reduce `SHOPIFY_REQUESTS_PER_SECOND` di .env
- Check API limits: Lihat di Shopify admin > Apps > API credentials

### Token expired

- Tokens tidak expire oleh Shopify (disimpan sampai app uninstalled)
- Jika error perlu re-install app

## 📖 Documentation Files

- [SHOPIFY-API.md](./SHOPIFY-API.md) - API Reference
- [SHOPIFY-DEV.md](./SHOPIFY-DEV.md) - Development Tips
- [SHOPIFY-DEPLOY.md](./SHOPIFY-DEPLOY.md) - Deployment Guide

## 📞 Support

- [Shopify API Docs](https://shopify.dev/api)
- [Shopify GraphQL Admin API](https://shopify.dev/api/admin-graphql)
- [Laravel Docs](https://laravel.com/docs)

## 📄 License

MIT License
