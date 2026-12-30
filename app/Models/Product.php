<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/**
 * @property int $id
 * @property int $vendor_id
 * @property int $category_id
 * @property ?int $brand_id
 * @property int $tax_class_id
 * @property ?int $size_guide_id
 * @property string $name
 * @property string $slug
 * @property ProductType $type
 * @property ?string $short_description
 * @property ?string $description
 * @property ?string $brand
 * @property int $base_price_pence
 * @property ?int $compare_at_price_pence
 * @property ?int $cost_price_pence
 * @property ?string $sku
 * @property bool $track_inventory
 * @property int $stock_quantity
 * @property int $low_stock_threshold
 * @property int $weight_grams
 * @property ProductStatus $status
 * @property bool $is_featured
 * @property bool $is_food_product
 * @property ?Carbon $published_at
 * @property float $rating_average
 * @property int $rating_count
 * @property ?string $meta_title
 * @property ?string $meta_description
 * @property ?string $ingredients
 * @property ?string $country_of_origin
 * @property ?string $manufacturer
 * @property ?string $storage_instructions
 * @property ?string $preparation_instructions
 * @property ?string $nutritional_info
 * @property ?string $net_weight
 * @property ?array<string, mixed> $allergens
 */
class Product extends Model implements HasMedia
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use HasSlug;
    use InteractsWithMedia;
    use LogsActivity;
    use SoftDeletes;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('products')
            ->logOnly(['name', 'sku', 'base_price_pence', 'compare_at_price_pence', 'stock_quantity', 'status', 'is_featured'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected $fillable = [
        'vendor_id',
        'category_id',
        'brand_id',
        'tax_class_id',
        'size_guide_id',
        'name',
        'slug',
        'type',
        'short_description',
        'description',
        'brand',
        'base_price_pence',
        'compare_at_price_pence',
        'cost_price_pence',
        'sku',
        'track_inventory',
        'stock_quantity',
        'low_stock_threshold',
        'weight_grams',
        'status',
        'is_featured',
        'is_food_product',
        'published_at',
        'rating_average',
        'rating_count',
        'meta_title',
        'meta_description',
        'ingredients',
        'country_of_origin',
        'manufacturer',
        'storage_instructions',
        'preparation_instructions',
        'nutritional_info',
        'net_weight',
        'allergens',
    ];

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery')
            ->useDisk('public');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->nonQueued()
            ->fit(Fit::Crop, 300, 375)
            ->format('webp');

        $this->addMediaConversion('card')
            ->nonQueued()
            ->fit(Fit::Crop, 600, 750)
            ->format('webp');

        $this->addMediaConversion('large')
            ->nonQueued()
            ->fit(Fit::Contain, 1200, 1500)
            ->format('webp');
    }

    /**
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brandRecord(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_product');
    }

    /**
     * @return BelongsTo<TaxClass, $this>
     */
    public function taxClass(): BelongsTo
    {
        return $this->belongsTo(TaxClass::class);
    }

    /**
     * @return BelongsTo<SizeGuide, $this>
     */
    public function sizeGuide(): BelongsTo
    {
        return $this->belongsTo(SizeGuide::class);
    }

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order');
    }

    /**
     * @return BelongsToMany<Attribute, $this>
     */
    public function attributes(): BelongsToMany
    {
        return $this->belongsToMany(Attribute::class, 'attribute_product')
            ->withPivot(['attribute_value_id', 'text_value'])
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function relatedProducts(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'product_relations', 'product_id', 'related_product_id')
            ->withPivot('type');
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * @return HasMany<ProductBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(ProductBatch::class);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Active->value);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeForVendor(Builder $query, Vendor|int $vendor): Builder
    {
        $vendorId = $vendor instanceof Vendor ? $vendor->id : $vendor;

        return $query->where('vendor_id', $vendorId);
    }

    public function inStock(): bool
    {
        if (! $this->track_inventory) {
            return true;
        }

        if ($this->type === ProductType::Variable) {
            return $this->variants->where('is_active', true)->sum('stock_quantity') > 0;
        }

        return $this->stock_quantity > 0;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'status' => ProductStatus::class,
            'base_price_pence' => 'integer',
            'compare_at_price_pence' => 'integer',
            'cost_price_pence' => 'integer',
            'track_inventory' => 'boolean',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'weight_grams' => 'integer',
            'is_featured' => 'boolean',
            'is_food_product' => 'boolean',
            'allergens' => 'array',
            'published_at' => 'datetime',
            'rating_average' => 'float',
            'rating_count' => 'integer',
        ];
    }
}
