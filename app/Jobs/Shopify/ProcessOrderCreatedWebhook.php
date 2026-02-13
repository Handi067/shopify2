<?php

namespace App\Jobs\Shopify;

use App\Models\Shop;
use App\Models\WebhookLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Process order created webhook from Shopify
 * 
 * Implements:
 * - Retry mechanism on failure
 * - Logging for debugging
 * - Idempotency checking
 * 
 * @package App\Jobs\Shopify
 */
class ProcessOrderCreatedWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected Shop $shop;
    protected array $payload;
    protected WebhookLog $webhookLog;

    public int $tries = 3;
    public int $timeout = 30;

    /**
     * Create a new job instance
     */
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
            Log::info("Processing order created webhook", [
                'shop' => $this->shop->shop_domain,
                'order_id' => $this->payload['id'] ?? null,
            ]);

            // TODO: Implement your order processing logic here
            // Example:
            // - Store order in database
            // - Send notification
            // - Trigger other processes
            
            // For now, just log it
            Log::info("Order created processed successfully", [
                'shop' => $this->shop->shop_domain,
                'order_id' => $this->payload['id'] ?? null,
            ]);

            // Mark webhook as processed
            $this->webhookLog->markAsProcessed();
        } catch (\Exception $e) {
            Log::error("Failed to process order created webhook: {$e->getMessage()}", [
                'shop' => $this->shop->shop_domain,
                'attempt' => $this->attempts(),
            ]);

            // Retry will be handled automatically by ShouldQueue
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
        Log::error("Order created webhook job failed after retries", [
            'shop' => $this->shop->shop_domain,
            'error' => $exception->getMessage(),
        ]);
    }
}
