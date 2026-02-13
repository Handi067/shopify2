<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopCustomer extends Model
{
    protected $table = 'shop_customers';

    protected $fillable = [
        'shop_id',
        'shopify_customer_id',
        'email',
        'first_name',
        'last_name',
        'phone',
        'orders_count',
        'total_spent',
        'verified_email',
        'data',
    ];

    protected $casts = [
        'verified_email' => 'boolean',
        'data' => 'json',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
