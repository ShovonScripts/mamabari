<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $zone_id
 * @property string $name
 * @property string $provider
 * @property ?string $carrier_name
 * @property int $estimated_min_days
 * @property int $estimated_max_days
 * @property ?int $free_shipping_threshold_pence
 * @property bool $is_active
 * @property int $sort_order
 */
class ShippingMethod extends Model
{
    protected $fillable = [
        'zone_id',
        'name',
        'provider',
        'carrier_name',
        'estimated_min_days',
        'estimated_max_days',
        'free_shipping_threshold_pence',
        'is_active',
        'sort_order',
    ];

    /**
     * @return BelongsTo<ShippingZone, $this>
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class, 'zone_id');
    }

    /**
     * @return HasMany<ShippingRate, $this>
     */
    public function rates(): HasMany
    {
        return $this->hasMany(ShippingRate::class, 'method_id')->orderBy('min_value');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estimated_min_days' => 'integer',
            'estimated_max_days' => 'integer',
            'free_shipping_threshold_pence' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
