<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $product_id
 * @property string $sku
 * @property ?int $price_pence
 * @property ?int $compare_at_price_pence
 * @property int $stock_quantity
 * @property ?int $weight_grams
 * @property ?string $barcode
 * @property bool $is_active
 * @property int $sort_order
 */
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'product_id',
        'sku',
        'price_pence',
        'compare_at_price_pence',
        'stock_quantity',
        'weight_grams',
        'barcode',
        'is_active',
        'sort_order',
    ];

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsToMany<AttributeValue, $this>
     */
    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(
            AttributeValue::class,
            'product_variant_attribute_values',
            'variant_id',
            'attribute_value_id',
        );
    }

    public function effectivePricePence(?int $fallbackBasePricePence = null): int
    {
        if ($this->price_pence !== null) {
            return $this->price_pence;
        }

        if ($fallbackBasePricePence !== null) {
            return $fallbackBasePricePence;
        }

        return $this->product->base_price_pence;
    }

    public function label(): string
    {
        return $this->attributeValues->pluck('value')->implode(' / ');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_pence' => 'integer',
            'compare_at_price_pence' => 'integer',
            'stock_quantity' => 'integer',
            'weight_grams' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
