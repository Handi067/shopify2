<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopProduct extends Model
{
    protected $table = 'shop_products';

    protected $fillable = [
        'shop_id',
        'shopify_product_id',
        'title',
        'description',
        'vendor',
        'product_type',
        'handle',
        'status',
        'published_at',
        'tags',
        'data',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'tags' => 'json',
        'data' => 'json',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
