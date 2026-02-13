<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Services\ShopifyApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Shopify Product Controller
 * 
 * Handles product-related API operations
 * 
 * @package App\Http\Controllers
 */
class ShopifyProductController extends Controller
{
    /**
     * Get all products for a shop
     * 
     * GET /api/shops/{shop}/products
     */
    public function index(Shop $shop, Request $request)
    {
        try {
            if (!$shop->isInstalled()) {
                return response()->json(['error' => 'App not installed on this shop'], 403);
            }

            $apiService = new ShopifyApiService($shop);
            $response = $apiService->getProducts(
                $request->query('limit', 50)
            );

            return response()->json($response);
        } catch (\Exception $e) {
            Log::error("Failed to get products: {$e->getMessage()}");
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get a single product
     * 
     * GET /api/shops/{shop}/products/{productId}
     */
    public function show(Shop $shop, string $productId)
    {
        try {
            if (!$shop->isInstalled()) {
                return response()->json(['error' => 'App not installed on this shop'], 403);
            }

            $apiService = new ShopifyApiService($shop);
            $response = $apiService->getProduct($productId);

            return response()->json($response);
        } catch (\Exception $e) {
            Log::error("Failed to get product: {$e->getMessage()}");
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Create a product
     * 
     * POST /api/shops/{shop}/products
     */
    public function store(Request $request, Shop $shop)
    {
        try {
            if (!$shop->isInstalled()) {
                return response()->json(['error' => 'App not installed on this shop'], 403);
            }

            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'body_html' => 'nullable|string',
                'vendor' => 'nullable|string',
                'product_type' => 'nullable|string',
                'tags' => 'nullable|string',
            ]);

            $apiService = new ShopifyApiService($shop);
            $response = $apiService->createProduct($validated);

            return response()->json($response, 201);
        } catch (\Exception $e) {
            Log::error("Failed to create product: {$e->getMessage()}");
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Update a product
     * 
     * PUT /api/shops/{shop}/products/{productId}
     */
    public function update(Request $request, Shop $shop, string $productId)
    {
        try {
            if (!$shop->isInstalled()) {
                return response()->json(['error' => 'App not installed on this shop'], 403);
            }

            $validated = $request->validate([
                'title' => 'nullable|string|max:255',
                'body_html' => 'nullable|string',
                'vendor' => 'nullable|string',
                'product_type' => 'nullable|string',
                'tags' => 'nullable|string',
            ]);

            $apiService = new ShopifyApiService($shop);
            $response = $apiService->updateProduct($productId, $validated);

            return response()->json($response);
        } catch (\Exception $e) {
            Log::error("Failed to update product: {$e->getMessage()}");
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Delete a product
     * 
     * DELETE /api/shops/{shop}/products/{productId}
     */
    public function destroy(Shop $shop, string $productId)
    {
        try {
            if (!$shop->isInstalled()) {
                return response()->json(['error' => 'App not installed on this shop'], 403);
            }

            $apiService = new ShopifyApiService($shop);
            $apiService->deleteProduct($productId);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error("Failed to delete product: {$e->getMessage()}");
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
