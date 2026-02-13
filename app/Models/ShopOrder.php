<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopOrder extends Model
{
    protected $table = 'shop_orders';

    protected $fillable = [
        'shop_id',
        'shopify_order_id',
        'order_number',
        'customer_id',
        'email',
        'phone',
        'status',
        'financial_status',
        'fulfillment_status',
        'total_price',
        'subtotal_price',
        'total_tax',
        'total_shipping',
        'currency',
        'created_at_shopify',
        'updated_at_shopify',
        'cancelled_at',
        'data',
    ];

    protected $casts = [
        'created_at_shopify' => 'datetime',
        'updated_at_shopify' => 'datetime',
        'cancelled_at' => 'datetime',
        'data' => 'json',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
