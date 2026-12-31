<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\Resources\ProductCardResource;
use App\Models\Attribute;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Combo;
use App\Models\HomepageSection;
use App\Models\Product;
use App\Models\ShippingZone;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Cache;

class StorefrontCacheService
{
    public const HOME_CACHE_KEY = 'mamabari.storefront.home';

    public const CATEGORY_TREE_CACHE_KEY = 'mamabari.storefront.category_tree';

    public const FILTERABLE_ATTRIBUTES_CACHE_KEY = 'mamabari.storefront.filterable_attributes';

    public const SHIPPING_ZONES_CACHE_KEY = 'mamabari.storefront.shipping_zones';

    /**
     * @var EloquentCollection<int, ShippingZone>|null
     */
    private ?EloquentCollection $memoizedShippingZones = null;

    /**
     * Cached public homepage data (TTL 5 minutes, auto-invalidated on model mutations).
     *
     * @return array{
     *   heroBanner: ?array<string, mixed>,
     *   categories: list<array<string, mixed>>,
     *   featuredProducts: list<array<string, mixed>>,
     *   featuredCombos: list<array<string, mixed>>,
     *   homepageSections: list<array<string, mixed>>
     * }
     */
    public function homePayload(): array
    {
        /** @var array{heroBanner: ?array<string, mixed>, categories: list<array<string, mixed>>, featuredProducts: list<array<string, mixed>>, featuredCombos: list<array<string, mixed>>, homepageSections: list<array<string, mixed>>} */
        return Cache::remember(self::HOME_CACHE_KEY, now()->addMinutes(5), static function (): array {
            $categories = Category::query()
                ->active()
                ->whereNull('parent_id')
                ->orderBy('sort_order')
                ->get(['id', 'name', 'slug', 'description', 'image'])
                ->toArray();

            $featuredProducts = Product::query()
                ->active()
                ->featured()
                ->with(['category', 'media', 'variants' => fn ($q) => $q->where('is_active', true)])
                ->orderByDesc('published_at')
                ->limit(8)
                ->get();

            $count = $featuredProducts->count();
            if ($count > 0 && $count < 8 && $count % 4 !== 0) {
                $target = $count < 4 ? 4 : 8;
                $missing = $target - $count;
                $extra = Product::query()
                    ->active()
                    ->whereNotIn('id', $featuredProducts->pluck('id')->all())
                    ->with(['category', 'media', 'variants' => fn ($q) => $q->where('is_active', true)])
                    ->orderByDesc('published_at')
                    ->limit($missing)
                    ->get();

                $featuredProducts = $featuredProducts->concat($extra);
            }

            $featuredCombos = Combo::query()
                ->live()
                ->with(['items.product.media'])
                ->orderByDesc('is_featured')
                ->orderBy('sort_order')
                ->limit(2)
                ->get()
                ->map(static fn (Combo $combo): array => [
                    'id' => $combo->id,
                    'title' => $combo->title,
                    'slug' => $combo->slug,
                    'description' => $combo->description,
                    'image_url' => $combo->imageUrl(),
                    'combo_price_pence' => $combo->combo_price_pence,
                    'regular_total_pence' => $combo->regularTotalPence(),
                    'savings_pence' => $combo->savingsPence(),
                    'savings_percent' => $combo->savingsPercent(),
                    'items_count' => $combo->items->count(),
                ])
                ->values()
                ->all();

            $heroBannerModel = Banner::query()
                ->live()
                ->where('placement', 'hero')
                ->orderBy('sort_order')
                ->first(['id', 'title', 'subtitle', 'cta_label', 'cta_url', 'image']);

            $homepageSections = HomepageSection::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'type', 'title', 'config', 'sort_order'])
                ->map(static fn (HomepageSection $section): array => [
                    'id' => $section->id,
                    'type' => $section->type,
                    'title' => $section->title,
                    'config' => $section->config ?? [],
                ])
                ->values()
                ->all();

            return [
                'heroBanner' => $heroBannerModel?->toArray(),
                'categories' => array_values($categories),
                'featuredProducts' => array_values(ProductCardResource::collection($featuredProducts)->resolve()),
                'featuredCombos' => $featuredCombos,
                'homepageSections' => $homepageSections,
            ];
        });
    }

    /**
     * Cached top-level active categories with active children for catalogue sidebar.
     *
     * @return list<array<string, mixed>>
     */
    public function categoryTree(): array
    {
        /** @var list<array<string, mixed>> */
        return Cache::remember(self::CATEGORY_TREE_CACHE_KEY, now()->addMinutes(15), static function (): array {
            return Category::query()
                ->active()
                ->whereNull('parent_id')
                ->with(['children' => fn ($q) => $q->active()->orderBy('sort_order')->select(['id', 'parent_id', 'name', 'slug'])])
                ->orderBy('sort_order')
                ->get(['id', 'name', 'slug'])
                ->values()
                ->toArray();
        });
    }

    /**
     * Cached filterable attributes with their values for catalogue sidebar.
     *
     * @return list<array{id: int, name: string, slug: string, values: list<array{id: int, value: string, slug: string, colour_hex: ?string}>}>
     */
    public function filterableAttributes(): array
    {
        /** @var list<array{id: int, name: string, slug: string, values: list<array{id: int, value: string, slug: string, colour_hex: ?string}>}> */
        return Cache::remember(self::FILTERABLE_ATTRIBUTES_CACHE_KEY, now()->addMinutes(15), static function (): array {
            return Attribute::query()
                ->where('is_filterable', true)
                ->with('values')
                ->orderBy('sort_order')
                ->get()
                ->map(static fn (Attribute $attr): array => [
                    'id' => $attr->id,
                    'name' => $attr->name,
                    'slug' => $attr->slug,
                    'values' => $attr->values->map(static fn ($v): array => [
                        'id' => $v->id,
                        'value' => $v->value,
                        'slug' => $v->slug,
                        'colour_hex' => $v->colour_hex,
                    ])->values()->all(),
                ])
                ->values()
                ->all();
        });
    }

    /**
     * Cached active shipping zones with postcodes, active methods, and rates.
     *
     * @return EloquentCollection<int, ShippingZone>
     */
    public function shippingZones(): EloquentCollection
    {
        if ($this->memoizedShippingZones !== null) {
            return $this->memoizedShippingZones;
        }

        /** @var EloquentCollection<int, ShippingZone> $zones */
        $zones = Cache::remember(self::SHIPPING_ZONES_CACHE_KEY, now()->addMinutes(15), static function (): EloquentCollection {
            return ShippingZone::query()
                ->where('is_active', true)
                ->with([
                    'postcodes',
                    'methods' => fn ($q) => $q->where('is_active', true)->with('rates')->orderBy('sort_order'),
                ])
                ->get();
        });

        return $this->memoizedShippingZones = $zones;
    }

    public function forgetHome(): void
    {
        Cache::forget(self::HOME_CACHE_KEY);
    }

    public function forgetCatalogue(): void
    {
        Cache::forget(self::HOME_CACHE_KEY);
        Cache::forget(self::CATEGORY_TREE_CACHE_KEY);
        Cache::forget(self::FILTERABLE_ATTRIBUTES_CACHE_KEY);
    }

    public function forgetShipping(): void
    {
        $this->memoizedShippingZones = null;
        Cache::forget(self::SHIPPING_ZONES_CACHE_KEY);
    }

    public function forgetAll(): void
    {
        $this->forgetCatalogue();
        $this->forgetShipping();
    }
}
