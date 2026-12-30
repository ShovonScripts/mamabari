<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $purchase_order_id
 * @property int $product_id
 * @property ?int $variant_id
 * @property int $ordered_quantity
 * @property int $received_quantity
 * @property int $unit_cost_pence
 * @property int $line_total_pence
 * @property ?string $batch_number
 * @property ?Carbon $best_before_date
 * @property ?Carbon $use_by_date
 */
class PurchaseOrderItem extends Model
{
    protected $fillable = [
        'purchase_order_id',
        'product_id',
        'variant_id',
        'ordered_quantity',
        'received_quantity',
        'unit_cost_pence',
        'line_total_pence',
        'batch_number',
        'best_before_date',
        'use_by_date',
    ];

    protected static function booted(): void
    {
        static::saving(function (PurchaseOrderItem $item): void {
            $item->line_total_pence = $item->ordered_quantity * $item->unit_cost_pence;
        });

        static::saved(function (PurchaseOrderItem $item): void {
            $item->purchaseOrder?->recalculateTotal();
        });

        static::deleted(function (PurchaseOrderItem $item): void {
            $item->purchaseOrder?->recalculateTotal();
        });
    }

    /**
     * @return BelongsTo<PurchaseOrder, $this>
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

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

    public function remainingQuantity(): int
    {
        return max(0, $this->ordered_quantity - $this->received_quantity);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ordered_quantity' => 'integer',
            'received_quantity' => 'integer',
            'unit_cost_pence' => 'integer',
            'line_total_pence' => 'integer',
            'best_before_date' => 'date',
            'use_by_date' => 'date',
        ];
    }
}
