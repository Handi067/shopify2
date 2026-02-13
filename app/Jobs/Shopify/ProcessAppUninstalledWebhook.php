<?php

namespace App\Jobs\Shopify;

use App\Models\Shop;
use App\Models\WebhookLog;
use App\Services\Shopify\ShopifyWebhookService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;


class ProcessAppUninstalledWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected Shop $shop;
    protected array $payload;
    protected WebhookLog $webhookLog;

    public int $tries = 3;
    public int $timeout = 30;

    
    public function __construct(Shop $shop, array $payload, WebhookLog $webhookLog)
    {
        $this->shop = $shop;
        $this->payload = $payload;
        $this->webhookLog = $webhookLog;
    }

    /**
     * Execute the job
     */
    public function handle(): void
    {
        try {
            Log::info("Processing app uninstalled webhook", [
                'shop' => $this->shop->shop_domain,
            ]);

            // Mark shop as uninstalled
            $this->shop->update([
                'uninstalled_at' => now(),
                'access_token' => null, // Clear the token for security
            ]);

            // Try to unregister webhooks
            // Note: This might fail if app is already uninstalled
            try {
                ShopifyWebhookService::unregisterWebhooks($this->shop);
            } catch (\Exception $e) {
                Log::warning("Could not unregister webhooks (app may be uninstalled): {$e->getMessage()}");
            }

            Log::info("App uninstalled processed successfully", [
                'shop' => $this->shop->shop_domain,
            ]);

            // Mark webhook as processed
            $this->webhookLog->markAsProcessed();
        } catch (\Exception $e) {
            Log::error("Failed to process app uninstalled webhook: {$e->getMessage()}", [
                'shop' => $this->shop->shop_domain,
                'attempt' => $this->attempts(),
            ]);

            if ($this->attempts() >= $this->tries) {
                $this->webhookLog->markAsProcessed($e->getMessage());
                $this->fail($e);
            } else {
                throw $e;
            }
        }
    }

    /**
     * Handle job failure
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("App uninstalled webhook job failed after retries", [
            'shop' => $this->shop->shop_domain,
            'error' => $exception->getMessage(),
        ]);
    }
}
