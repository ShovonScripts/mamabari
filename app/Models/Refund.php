<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $payment_id
 * @property int $order_id
 * @property ?int $return_id
 * @property int $amount_pence
 * @property ?string $reason
 * @property ?string $provider_refund_id
 * @property string $status
 * @property ?int $created_by
 */
class Refund extends Model
{
    protected $fillable = [
        'payment_id',
        'order_id',
        'return_id',
        'amount_pence',
        'reason',
        'provider_refund_id',
        'status',
        'created_by',
    ];

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_pence' => 'integer',
        ];
    }
}
