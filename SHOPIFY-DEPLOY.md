# Shopify App Deployment Guide

Panduan deployment Shopify App ke Railway.app (gratis).

## 🚀 Deployment ke Railway.app

### 1. Setup Railway Account

1. Buka https://railway.app
2. Login/signup dengan GitHub
3. Create new project

### 2. Connect GitHub Repository

1. Click "New Project" di Railway dashboard
2. Select "Deploy from GitHub Repo"
3. Select repository yang berisi Shopify app
4. Click "Deploy Now"

Railway akan auto-detect dengan Procfile.

### 3. Create Procfile

```
# Procfile (di root directory)
web: vendor/bin/heroku-php-apache2 public/
worker: php artisan queue:work database --tries=3
```

### 4. Setup Environment Variables

Di Railway dashboard, set:

```
# Database
DATABASE_URL=postgresql://...
# Atau auto-detected dari Railway PostgreSQL

# App
APP_NAME=ShopifyApp
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:... (generate: php artisan key:generate)
APP_URL=https://your-app.up.railway.app

# Session
SESSION_DRIVER=database
SESSION_DOMAIN=.railway.app

# Queue
QUEUE_CONNECTION=database

# Shopify
SHOPIFY_API_KEY=your_api_key
SHOPIFY_API_SECRET=your_api_secret
SHOPIFY_API_VERSION=2024-10
SHOPIFY_SCOPES=write_products,read_products,write_orders,read_orders
SHOPIFY_REDIRECT_URI=https://your-app.up.railway.app/shopify/auth/callback
SHOPIFY_WEBHOOKS_ENABLED=true
SHOPIFY_API_TIMEOUT=30
SHOPIFY_API_RETRY_ATTEMPTS=3
SHOPIFY_RATE_LIMITING_ENABLED=true
SHOPIFY_REQUESTS_PER_SECOND=2

# Mail (gunakan Mailgun atau SendGrid)
MAIL_MAILER=mailgun
MAILGUN_DOMAIN=your-domain.mailgun.org
MAILGUN_SECRET=your-key

# Cache & Queue
CACHE_STORE=redis
REDIS_URL=redis://... (auto-detected dari Railway Redis)
```

### 5. Add PostgreSQL Database

```bash
# Di Railway dashboard
1. Click "Add Service"
2. Select "PostgreSQL"
3. Railway auto-set DATABASE_URL
```

### 6. Add Redis (optional, untuk caching)

```bash
# Di Railway dashboard
1. Click "Add Service"
2. Select "Redis"
3. Railway auto-set REDIS_URL
```

### 7. Deploy

```bash
# Push ke GitHub
git push origin main

# Railway auto-deploys
# Check logs di dashboard
```

## 📝 Production Checklist

### Security

- [ ] `APP_DEBUG=false` di .env
- [ ] `APP_ENV=production` di .env
- [ ] HTTPS only (Railway auto-enable)
- [ ] CSRF tokens di form
- [ ] Validate all input
- [ ] Update `SHOPIFY_API_SECRET` dengan production secret
- [ ] Use strong `APP_KEY`

### Database

- [ ] Run migrations: `php artisan migrate --force`
- [ ] Backup database sebelum deploy
- [ ] Monitor DB connection pooling

### Webhooks

- [ ] Update `SHOPIFY_REDIRECT_URI` dengan production domain
- [ ] Register webhooks untuk production store
- [ ] Test webhooks dengan real requests
- [ ] Monitor webhook logs untuk errors

### Performance

- [ ] Cache config: `php artisan config:cache`
- [ ] Cache routes: `php artisan route:cache`
- [ ] Optimize autoloader: `composer install --optimize-autoloader --no-dev`
- [ ] Enable Redis caching
- [ ] Queue worker scaled up untuk webhooks

### Monitoring

- [ ] Setup error tracking (Sentry, Bugsnag)
- [ ] Monitor queue jobs
- [ ] Monitor API rate limits
- [ ] Setup alerts untuk errors

## 🔄 Deployment Process

### First Time Deploy

```bash
cd my-app

# 1. Update environment for production
# Edit .env or use Railway dashboard

# 2. Push to GitHub
git add .
git commit -m "Prepare for production"
git push origin main

# Railway auto-triggers deploy

# 3. After deployment, SSH to run migrations
railway shell

# Run migrations
php artisan migrate --force

# Seed data jika diperlukan
php artisan db:seed

# Exit
exit
```

### Continuous Deployment

```bash
# Setiap push ke main branch
git push origin main

# Railway otomatis:
# 1. Build aplikasi
# 2. Run composer install
# 3. Deploy ke production
# 4. Restart web dyno

# Check logs di Railway dashboard
```

## 🔧 Common Tasks

### SSH to Production

```bash
railway shell
```

Di dalam shell:

```bash
php artisan tinker
php artisan migrate
php artisan queue:work
tail -f storage/logs/laravel.log
```

### View Logs

```bash
# Di Railway dashboard: View Logs tab

# Atau dari CLI:
railway logs
```

### Database Backup

```bash
# Export PostgreSQL database
railway shell pg_dump > backup.sql

# Import ke local
psql -d local_db < backup.sql
```

### Scale Queue Worker

Di Railway dashboard:

```
Services > worker > Scale
Set to 1 replica (atau lebih untuk high volume)
```

## 🐛 Troubleshooting

### Migrations Failed

```bash
railway shell
php artisan migrate --force --verbose
php artisan migrate:refresh --force (reset)
```

### Queue Not Processing

```bash
# Check queue status
railway shell
php artisan queue:work database --verbose

# Check failed jobs
php artisan queue:failed
php artisan queue:retry all
```

### HTTPS Issues

- Railway auto-provides SSL
- Ensure `APP_URL` uses `https://`
- Update SHOPIFY_REDIRECT_URI to https

### Webhook Not Receiving

- Check `APP_URL` correct
- Verify Shopify app settings pointing to production
- Monitor logs: `railway logs`
- Check webhook signature: WebhookLog table

## 📊 Performance Tips

### Database

```php
// Use eager loading
Shop::with('webhookLogs')->get();

// Add indexes
Schema::table('webhook_logs', function (Blueprint $table) {
    $table->index(['shop_id', 'topic']);
});
```

### Cache

```php
// Cache shop data
$shop = Cache::remember("shop.{$id}", 3600, function () {
    return Shop::find($id);
});
```

### Queue

```
# Process webhooks in background
ProcessOrderCreatedWebhook::dispatch($shop, $data, $log);

# Increase workers jika queue terpisah
workers: php artisan queue:work database --queue=default,webhooks
```

## 🔐 Secrets Management

### Store Sensitive Data

```bash
# Di Railway > Variables
SHOPIFY_API_SECRET=xxx... (don't commit to git)

# In app, use:
config('shopify.api_secret')

# Never log secrets:
Log::info("Shop connected"); // OK
Log::info("Token: {$token}"); // BAD
```

## 📈 Scaling

### For High Volume

1. **Database**: Upgrade PostgreSQL tier
2. **Queue**: Multiple workers
3. **Cache**: Redis for session/cache
4. **API**: Rate limiting configured
5. **CDN**: Serve static via Cloudflare

### Cost Optimization

- Railway: $5/month free credits
- PostgreSQL: $7-15/month depending on usage
- Redis: $7/month
- Total: ~$20-30/month per app
- Or upgrade to higher tier: $25/month

## 🚨 Production Issues Handling

### Rate Limited by Shopify

```
Error: API rate limit exceeded
Solution:
1. Check SHOPIFY_REQUESTS_PER_SECOND
2. Reduce persecondan jika 429 errors
3. Implement backoff strategy
```

### Database Connection Pool Exhausted

```
Error: No idle connections available
Solution:
1. Upgrade database tier
2. Set max_connections lower
3. Monitor active connections
```

### Memory/CPU Spike

```
Check:
1. Queue worker consuming memory
2. Large API responses
3. Unoptimized queries

Fix:
1. Break into smaller chunks
2. Implement batching
3. Add caching
```

## 📞 Support

- [Railway Docs](https://docs.railway.app)
- [Laravel Deployment](https://laravel.com/docs/deployment)
- [Shopify API Status](https://status.shopify.com)

---

**Last Updated:** February 2025
**Platform:** Railway.app
**Database:** PostgreSQL
**Cache:** Redis
