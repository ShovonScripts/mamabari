<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InventoryMovementReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property ?int $variant_id
 * @property int $quantity_change
 * @property InventoryMovementReason $reason
 * @property ?string $reference_type
 * @property ?int $reference_id
 * @property ?string $note
 * @property ?int $user_id
 */
class InventoryMovement extends Model
{
    protected $fillable = [
        'product_id',
        'variant_id',
        'quantity_change',
        'reason',
        'reference_type',
        'reference_id',
        'note',
        'user_id',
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity_change' => 'integer',
            'reason' => InventoryMovementReason::class,
        ];
    }
}
