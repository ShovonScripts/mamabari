<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property string $provider
 * @property string $provider_payment_id
 * @property ?string $method
 * @property PaymentStatus $status
 * @property int $amount_pence
 * @property string $currency
 * @property ?array<string, mixed> $raw_payload
 * @property ?Carbon $paid_at
 */
class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'provider',
        'provider_payment_id',
        'method',
        'status',
        'amount_pence',
        'currency',
        'raw_payload',
        'paid_at',
    ];

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return HasMany<Refund, $this>
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount_pence' => 'integer',
            'raw_payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }
}
