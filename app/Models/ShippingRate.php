<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $method_id
 * @property string $type
 * @property int $min_value
 * @property ?int $max_value
 * @property int $price_pence
 */
class ShippingRate extends Model
{
    protected $fillable = [
        'method_id',
        'type',
        'min_value',
        'max_value',
        'price_pence',
    ];

    /**
     * @return BelongsTo<ShippingMethod, $this>
     */
    public function method(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class, 'method_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_value' => 'integer',
            'max_value' => 'integer',
            'price_pence' => 'integer',
        ];
    }
}
