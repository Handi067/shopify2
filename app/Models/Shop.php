<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Model for Shopify store
 * 
 * @property int $id
 * @property string $shop_domain
 * @property string $access_token (encrypted)
 * @property array $scopes
 * @property \Carbon\Carbon $installed_at
 * @property \Carbon\Carbon|null $uninstalled_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Shop extends Model
{
    protected $fillable = [
        'shop_domain',
        'access_token',
        'scopes',
        'installed_at',
        'uninstalled_at',
    ];

    protected $casts = [
        'scopes' => 'json',
        'installed_at' => 'datetime',
        'uninstalled_at' => 'datetime',
    ];

    /**
     * Get webhook logs for this shop
     */
    public function webhookLogs(): HasMany
    {
        return $this->hasMany(WebhookLog::class);
    }

    /**
     * Check if the app is currently installed on this shop
     */
    public function isInstalled(): bool
    {
        return $this->installed_at !== null && $this->uninstalled_at === null;
    }

    /**
     * Decrypt the access token
     * Laravel automatically handles encryption/decryption
     */
    public function getAccessTokenAttribute($value): ?string
    {
        return $value ? decrypt($value) : null;
    }

    /**
     * Encrypt the access token before saving
     */
    public function setAccessTokenAttribute($value): void
    {
        $this->attributes['access_token'] = $value ? encrypt($value) : null;
    }
}
