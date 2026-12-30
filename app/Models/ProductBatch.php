<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $product_id
 * @property ?int $variant_id
 * @property string $batch_number
 * @property ?Carbon $manufacturing_date
 * @property ?Carbon $best_before_date
 * @property ?Carbon $use_by_date
 * @property int $quantity
 * @property string $status
 * @property ?string $storage_location
 */
class ProductBatch extends Model
{
    protected $fillable = [
        'product_id',
        'variant_id',
        'batch_number',
        'manufacturing_date',
        'best_before_date',
        'use_by_date',
        'quantity',
        'status',
        'storage_location',
    ];

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /**
     * Effective expiry date (use_by takes strict food-safety precedence over best_before).
     */
    public function effectiveExpiryDate(): ?Carbon
    {
        return $this->use_by_date ?? $this->best_before_date;
    }

    public function isExpired(): bool
    {
        $expiry = $this->effectiveExpiryDate();

        return $expiry !== null && $expiry->isBefore(today());
    }

    public function isNearExpiry(int $days = 30): bool
    {
        $expiry = $this->effectiveExpiryDate();

        return $expiry !== null
            && ! $expiry->isBefore(today())
            && $expiry->lte(today()->addDays($days));
    }

    /**
     * Scope for FEFO (First Expired, First Out) allocation: excludes expired, quarantined, or empty batches.
     *
     * @param  Builder<ProductBatch>  $query
     * @return Builder<ProductBatch>
     */
    public function scopeSellableFefo(Builder $query): Builder
    {
        $today = today()->toDateString();

        return $query
            ->where('status', 'active')
            ->where('quantity', '>', 0)
            ->where(fn (Builder $q) => $q->whereNull('use_by_date')->orWhereDate('use_by_date', '>=', $today))
            ->where(fn (Builder $q) => $q->whereNull('best_before_date')->orWhereDate('best_before_date', '>=', $today))
            ->orderByRaw('COALESCE(use_by_date, best_before_date, "9999-12-31") ASC')
            ->orderBy('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'manufacturing_date' => 'date',
            'best_before_date' => 'date',
            'use_by_date' => 'date',
            'quantity' => 'integer',
        ];
    }
}
