<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Webhook log model for tracking Shopify webhooks
 * 
 * @property int $id
 * @property int $shop_id
 * @property string $topic
 * @property array $payload
 * @property string $hmac
 * @property bool $verified
 * @property \Carbon\Carbon|null $processed_at
 * @property string|null $error
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class WebhookLog extends Model
{
    protected $fillable = [
        'shop_id',
        'topic',
        'payload',
        'hmac',
        'verified',
        'processed_at',
        'error',
    ];

    protected $casts = [
        'payload' => 'json',
        'verified' => 'boolean',
        'processed_at' => 'datetime',
    ];

    /**
     * Get the shop that owns this webhook log
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * Mark webhook as processed
     */
    public function markAsProcessed(?string $error = null): void
    {
        $this->update([
            'processed_at' => now(),
            'error' => $error,
        ]);
    }
}
