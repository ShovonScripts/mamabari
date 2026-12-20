<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property bool $is_default
 * @property bool $is_active
 */
class ShippingZone extends Model
{
    protected $fillable = [
        'name',
        'is_default',
        'is_active',
    ];

    /**
     * @return HasMany<ShippingZonePostcode, $this>
     */
    public function postcodes(): HasMany
    {
        return $this->hasMany(ShippingZonePostcode::class, 'zone_id');
    }

    /**
     * @return HasMany<ShippingMethod, $this>
     */
    public function methods(): HasMany
    {
        return $this->hasMany(ShippingMethod::class, 'zone_id')->orderBy('sort_order');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
