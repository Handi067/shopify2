<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Services\ShopifyApiService;
use Illuminate\Support\Facades\Log;

/**
 * Shopify Order Controller
 * 
 * Handles order-related API operations
 * 
 * @package App\Http\Controllers
 */
class ShopifyOrderController extends Controller
{
    /**
     * Get all orders for a shop
     * 
     * GET /api/shops/{shop}/orders
     */
    public function index(Shop $shop)
    {
        try {
            if (!$shop->isInstalled()) {
                return response()->json(['error' => 'App not installed on this shop'], 403);
            }

            $apiService = new ShopifyApiService($shop);
            $response = $apiService->getOrders();

            return response()->json($response);
        } catch (\Exception $e) {
            Log::error("Failed to get orders: {$e->getMessage()}");
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get a single order
     * 
     * GET /api/shops/{shop}/orders/{orderId}
     */
    public function show(Shop $shop, string $orderId)
    {
        try {
            if (!$shop->isInstalled()) {
                return response()->json(['error' => 'App not installed on this shop'], 403);
            }

            $apiService = new ShopifyApiService($shop);
            $response = $apiService->getOrder($orderId);

            return response()->json($response);
        } catch (\Exception $e) {
            Log::error("Failed to get order: {$e->getMessage()}");
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
