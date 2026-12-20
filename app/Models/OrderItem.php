<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property ?int $product_id
 * @property ?int $variant_id
 * @property int $vendor_id
 * @property string $name
 * @property ?string $variant_label
 * @property ?string $sku
 * @property ?string $image_path
 * @property int $quantity
 * @property int $unit_price_pence
 * @property int $discount_pence
 * @property int $tax_rate_bps
 * @property int $tax_pence
 * @property int $total_pence
 */
class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'variant_id',
        'vendor_id',
        'name',
        'variant_label',
        'sku',
        'image_path',
        'quantity',
        'unit_price_pence',
        'discount_pence',
        'tax_rate_bps',
        'tax_pence',
        'total_pence',
    ];

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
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

    /**
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_pence' => 'integer',
            'discount_pence' => 'integer',
            'tax_rate_bps' => 'integer',
            'tax_pence' => 'integer',
            'total_pence' => 'integer',
        ];
    }
}
