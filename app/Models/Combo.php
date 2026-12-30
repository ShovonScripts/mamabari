<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property ?string $description
 * @property ?string $image
 * @property int $combo_price_pence
 * @property bool $is_featured
 * @property bool $is_active
 * @property ?Carbon $starts_at
 * @property ?Carbon $ends_at
 * @property int $sort_order
 */
class Combo extends Model
{
    use HasSlug;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'image',
        'combo_price_pence',
        'is_featured',
        'is_active',
        'starts_at',
        'ends_at',
        'sort_order',
    ];

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug');
    }

    /**
     * @return HasMany<ComboItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ComboItem::class);
    }

    /**
     * @param  Builder<Combo>  $query
     * @return Builder<Combo>
     */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    public function regularTotalPence(): int
    {
        $total = 0;
        foreach ($this->items as $item) {
            if ($item->product !== null) {
                $total += $item->product->base_price_pence * $item->quantity;
            }
        }

        return $total;
    }

    public function savingsPence(): int
    {
        return max(0, $this->regularTotalPence() - $this->combo_price_pence);
    }

    public function savingsPercent(): int
    {
        $regular = $this->regularTotalPence();
        if ($regular <= 0) {
            return 0;
        }

        return (int) round(($this->savingsPence() / $regular) * 100);
    }

    public function imageUrl(): ?string
    {
        if (empty($this->image)) {
            $firstProduct = $this->items->first()?->product;

            return $firstProduct?->getFirstMediaUrl('gallery', 'card') ?: null;
        }

        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://') || str_starts_with($this->image, '/')) {
            return $this->image;
        }

        return '/storage/'.ltrim($this->image, '/');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'combo_price_pence' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }
}
