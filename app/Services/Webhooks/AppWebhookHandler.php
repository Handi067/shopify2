<?php

namespace App\Services\Webhooks;

use App\Models\Shop;
use Illuminate\Support\Facades\Log;

class AppWebhookHandler
{
    /**
     * Handle app uninstalled event
     */
    public static function handleUninstalled(Shop $shop): void
    {
        try {
            $shop->update([
                'is_active' => false,
                'access_token' => null,
            ]);

            Log::info("App uninstalled from shop: {$shop->shop_domain}");
        } catch (\Exception $e) {
            Log::error("Error handling app uninstalled: " . $e->getMessage());
        }
    }
}
