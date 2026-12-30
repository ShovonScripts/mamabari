<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FulfilmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property string $number
 * @property ?int $user_id
 * @property string $email
 * @property OrderStatus $status
 * @property PaymentStatus $payment_status
 * @property FulfilmentStatus $fulfilment_status
 * @property string $currency
 * @property int $subtotal_pence
 * @property int $discount_pence
 * @property int $shipping_pence
 * @property int $tax_pence
 * @property int $total_pence
 * @property ?string $coupon_code
 * @property ?string $shipping_method_name
 * @property ?string $customer_note
 * @property ?string $admin_note
 * @property ?Carbon $placed_at
 * @property ?Carbon $paid_at
 * @property ?Carbon $cancelled_at
 * @property ?string $ip_address
 * @property bool $marketing_consent
 */
class Order extends Model
{
    use LogsActivity;
    use SoftDeletes;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('orders')
            ->logOnly(['status', 'payment_status', 'fulfilment_status', 'total_pence'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected $fillable = [
        'number',
        'user_id',
        'email',
        'status',
        'payment_status',
        'fulfilment_status',
        'currency',
        'subtotal_pence',
        'discount_pence',
        'shipping_pence',
        'tax_pence',
        'total_pence',
        'coupon_code',
        'shipping_method_name',
        'customer_note',
        'admin_note',
        'placed_at',
        'paid_at',
        'cancelled_at',
        'ip_address',
        'marketing_consent',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<OrderAddress, $this>
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(OrderAddress::class);
    }

    /**
     * @return HasOne<OrderAddress, $this>
     */
    public function shippingAddress(): HasOne
    {
        return $this->hasOne(OrderAddress::class)->where('type', 'shipping');
    }

    /**
     * @return HasOne<OrderAddress, $this>
     */
    public function billingAddress(): HasOne
    {
        return $this->hasOne(OrderAddress::class)->where('type', 'billing');
    }

    /**
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at');
    }

    /**
     * @return HasMany<Shipment, $this>
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<Refund, $this>
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /**
     * @return HasOne<Invoice, $this>
     */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    /**
     * @return HasMany<OrderReturn, $this>
     */
    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'fulfilment_status' => FulfilmentStatus::class,
            'subtotal_pence' => 'integer',
            'discount_pence' => 'integer',
            'shipping_pence' => 'integer',
            'tax_pence' => 'integer',
            'total_pence' => 'integer',
            'placed_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'marketing_consent' => 'boolean',
        ];
    }
}
