<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Enums\UkAllergen;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\HtmlSanitizer;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function show(string $slug): Response
    {
        $product = Product::query()
            ->active()
            ->with([
                'category.parent',
                'media',
                'taxClass.rates' => fn ($q) => $q->where('country_code', 'GB')->where('is_active', true),
                'sizeGuide:id,name,content',
                'attributes.values',
                'variants' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
                'variants.attributeValues.attribute',
                'relatedProducts' => fn ($q) => $q->active()->with(['category', 'media', 'variants']),
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        $product->variants->each(fn (ProductVariant $v) => $v->setRelation('product', $product));

        $images = $product->getMedia('gallery')->map(fn ($media): array => [
            'id' => $media->id,
            'thumb' => $media->getUrl('thumb'),
            'card' => $media->getUrl('card'),
            'large' => $media->getUrl('large'),
            'alt' => $media->getCustomProperty('alt', $product->name),
        ])->values()->all();

        // Build variant options grouped by attribute (e.g. Size, Colour)
        /** @var Collection<int, array{attribute_id: int, name: string, slug: string, values: list<array{id: int, value: string, slug: string, colour_hex: ?string}>}> $variantAttributes */
        $variantAttributes = $product->variants
            ->flatMap(fn (ProductVariant $v) => $v->attributeValues)
            ->unique('id')
            ->groupBy('attribute_id')
            ->map(function (Collection $values): array {
                $first = $values->first();
                $attr = $first?->attribute;

                return [
                    'attribute_id' => $attr->id ?? 0,
                    'name' => $attr->name ?? '',
                    'slug' => $attr->slug ?? '',
                    'values' => $values->sortBy('sort_order')->map(fn ($v): array => [
                        'id' => $v->id,
                        'value' => $v->value,
                        'slug' => $v->slug,
                        'colour_hex' => $v->colour_hex,
                    ])->values()->all(),
                ];
            })
            ->values();

        $variants = $product->variants->map(fn (ProductVariant $v): array => [
            'id' => $v->id,
            'sku' => $v->sku,
            'price_pence' => $v->effectivePricePence($product->base_price_pence),
            'compare_at_price_pence' => $v->compare_at_price_pence ?? $product->compare_at_price_pence,
            'stock_quantity' => $v->stock_quantity,
            'label' => $v->label(),
            'attribute_value_ids' => $v->attributeValues->pluck('id')->values()->all(),
        ])->values()->all();

        $specs = $product->attributes->map(function ($attr): array {
            $pivot = $attr->pivot;
            /** @var ?string $valueLabel */
            $valueLabel = $pivot?->getAttribute('text_value');
            /** @var ?int $valueId */
            $valueId = $pivot?->getAttribute('attribute_value_id');
            if ($valueLabel === null && $valueId !== null) {
                $valueLabel = $attr->values->firstWhere('id', $valueId)?->value;
            }

            return [
                'name' => $attr->name,
                'value' => $valueLabel ?? '',
            ];
        })->filter(fn (array $s): bool => $s['value'] !== '')->values()->all();

        $taxRateBps = $product->taxClass->rates->first()->rate_bps ?? 2000;

        return Inertia::render('Product/Show', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'type' => $product->type->value,
                'brand' => $product->brand,
                'sku' => $product->sku,
                'short_description' => $product->short_description,
                'description' => HtmlSanitizer::clean($product->description),
                'base_price_pence' => $product->base_price_pence,
                'compare_at_price_pence' => $product->compare_at_price_pence,
                'track_inventory' => $product->track_inventory,
                'stock_quantity' => $product->stock_quantity,
                'low_stock_threshold' => $product->low_stock_threshold,
                'in_stock' => $product->inStock(),
                'rating_average' => $product->rating_average,
                'rating_count' => $product->rating_count,
                'tax_rate_bps' => $taxRateBps,
                'meta_title' => $product->meta_title ?: $product->name,
                'meta_description' => $product->meta_description ?: $product->short_description,
                'category' => $product->category ? [
                    'name' => $product->category->name,
                    'slug' => $product->category->slug,
                    'parent' => $product->category->parent ? [
                        'name' => $product->category->parent->name,
                        'slug' => $product->category->parent->slug,
                    ] : null,
                ] : null,
                'size_guide' => $product->sizeGuide ? [
                    'name' => $product->sizeGuide->name,
                    'content' => HtmlSanitizer::clean($product->sizeGuide->content),
                ] : null,
                'food_info' => $product->is_food_product ? [
                    'net_weight' => $product->net_weight,
                    'country_of_origin' => $product->country_of_origin,
                    'manufacturer' => $product->manufacturer,
                    'ingredients' => $product->ingredients,
                    'storage_instructions' => $product->storage_instructions,
                    'preparation_instructions' => $product->preparation_instructions,
                    'nutritional_info' => $product->nutritional_info,
                    'allergens' => [
                        'contains' => array_values(array_map(
                            fn (string $v): string => UkAllergen::tryFrom($v)?->label() ?? $v,
                            is_array($product->allergens['contains'] ?? null) ? $product->allergens['contains'] : [],
                        )),
                        'may_contain' => array_values(array_map(
                            fn (string $v): string => UkAllergen::tryFrom($v)?->label() ?? $v,
                            is_array($product->allergens['may_contain'] ?? null) ? $product->allergens['may_contain'] : [],
                        )),
                        'free' => array_values(array_map(
                            fn (string $v): string => UkAllergen::tryFrom($v)?->label() ?? $v,
                            is_array($product->allergens['free'] ?? null) ? $product->allergens['free'] : [],
                        )),
                    ],
                ] : null,
                'images' => $images,
                'variant_attributes' => $variantAttributes,
                'variants' => $variants,
                'specs' => $specs,
            ],
            'reviews' => $product->reviews()
                ->approved()
                ->with('user:id,name')
                ->latest()
                ->get()
                ->map(fn ($review): array => [
                    'id' => $review->id,
                    'author' => $review->user->name ?? 'Customer',
                    'rating' => $review->rating,
                    'title' => $review->title,
                    'body' => $review->body,
                    'verified_purchase' => $review->order_item_id !== null,
                    'created_at' => $review->created_at?->format('d/m/Y'),
                ])->values()->all(),
            'relatedProducts' => ProductCardResource::collection($product->relatedProducts)->resolve(),
        ]);
    }
}
