<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\ProductType;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $media = $this->getMedia('gallery');
        $primaryImage = $media->first()?->getUrl('card');
        $hoverImage = $media->skip(1)->first()?->getUrl('card');

        $discountPercent = null;
        if ($this->compare_at_price_pence !== null && $this->compare_at_price_pence > $this->base_price_pence) {
            $discountPercent = (int) round((($this->compare_at_price_pence - $this->base_price_pence) / $this->compare_at_price_pence) * 100);
        }

        $totalStock = $this->type === ProductType::Variable
            ? (int) $this->variants->where('is_active', true)->sum('stock_quantity')
            : $this->stock_quantity;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'type' => $this->type->value,
            'category' => $this->category ? [
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ] : null,
            'base_price_pence' => $this->base_price_pence,
            'compare_at_price_pence' => $this->compare_at_price_pence,
            'discount_percent' => $discountPercent,
            'image_url' => $primaryImage ?: null,
            'hover_image_url' => $hoverImage ?: null,
            'rating_average' => $this->rating_average,
            'rating_count' => $this->rating_count,
            'in_stock' => ! $this->track_inventory || $totalStock > 0,
            'is_low_stock' => $this->track_inventory && $totalStock > 0 && $totalStock <= $this->low_stock_threshold,
            'is_new' => $this->published_at !== null && $this->published_at->gt(now()->subDays(30)),
        ];
    }
}
