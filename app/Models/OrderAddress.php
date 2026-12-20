<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property string $type
 * @property string $full_name
 * @property string $line_1
 * @property ?string $line_2
 * @property string $city
 * @property ?string $county
 * @property string $postcode
 * @property string $country_code
 * @property ?string $phone
 */
class OrderAddress extends Model
{
    protected $fillable = [
        'order_id',
        'type',
        'full_name',
        'line_1',
        'line_2',
        'city',
        'county',
        'postcode',
        'country_code',
        'phone',
    ];

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
