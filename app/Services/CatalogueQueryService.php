<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProductType;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class CatalogueQueryService
{
    /**
     * Filter, sort, and paginate active products for storefront listings and search.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function list(array $filters, ?Category $category = null, int $perPage = 24): LengthAwarePaginator
    {
        $query = Product::query()
            ->active()
            ->with(['category', 'media', 'variants' => fn ($q) => $q->where('is_active', true)]);

        // Category scope (explicit category route or query param)
        $targetCategory = $category;
        if ($targetCategory === null && ! empty($filters['category']) && is_string($filters['category'])) {
            $targetCategory = Category::query()->active()->where('slug', $filters['category'])->first();
        }

        if ($targetCategory !== null) {
            $categoryIds = $this->descendantCategoryIds($targetCategory);
            $query->where(function (Builder $q) use ($categoryIds): void {
                $q->whereIn('category_id', $categoryIds)
                    ->orWhereHas('categories', fn (Builder $cq) => $cq->whereIn('categories.id', $categoryIds));
            });
        }

        // Brand filter (slug or legacy brand text match)
        if (! empty($filters['brand']) && is_string($filters['brand'])) {
            $brandSlug = trim($filters['brand']);
            $brand = Brand::query()->where('is_active', true)->where('slug', $brandSlug)->first();
            if ($brand !== null) {
                $query->where(function (Builder $bq) use ($brand): void {
                    $bq->where('brand_id', $brand->id)
                        ->orWhere('brand', $brand->name);
                });
            } else {
                $query->where('brand', $brandSlug);
            }
        }

        // Search query (FULLTEXT + SKU fallback)
        if (! empty($filters['q']) && is_string($filters['q'])) {
            $term = trim($filters['q']);
            if ($term !== '') {
                $this->applySearch($query, $term);
            }
        }

        // Price range (in pounds from query string -> pence)
        if (isset($filters['min_price']) && is_numeric($filters['min_price'])) {
            $minPence = (int) round((float) $filters['min_price'] * 100);
            $query->where('base_price_pence', '>=', $minPence);
        }

        if (isset($filters['max_price']) && is_numeric($filters['max_price'])) {
            $maxPence = (int) round((float) $filters['max_price'] * 100);
            $query->where('base_price_pence', '<=', $maxPence);
        }

        // On sale
        if (! empty($filters['on_sale'])) {
            $query->whereNotNull('compare_at_price_pence')
                ->whereColumn('compare_at_price_pence', '>', 'base_price_pence');
        }

        // In stock
        if (! empty($filters['in_stock'])) {
            $query->where(function (Builder $q): void {
                $q->where('track_inventory', false)
                    ->orWhere(function (Builder $sq): void {
                        $sq->where('type', ProductType::Simple->value)
                            ->where('stock_quantity', '>', 0);
                    })
                    ->orWhere(function (Builder $vq): void {
                        $vq->where('type', ProductType::Variable->value)
                            ->whereHas('variants', fn (Builder $v) => $v->where('is_active', true)->where('stock_quantity', '>', 0));
                    });
            });
        }

        // Minimum rating
        if (isset($filters['rating']) && is_numeric($filters['rating'])) {
            $query->where('rating_average', '>=', (float) $filters['rating']);
        }

        // Attribute filters (?attr[colour]=emerald,ivory)
        if (! empty($filters['attr']) && is_array($filters['attr'])) {
            foreach ($filters['attr'] as $attrSlug => $valueSlugs) {
                $slugs = is_array($valueSlugs)
                    ? $valueSlugs
                    : array_filter(explode(',', (string) $valueSlugs));

                if ($slugs === []) {
                    continue;
                }

                $query->where(function (Builder $aq) use ($attrSlug, $slugs): void {
                    $aq->whereHas('attributes', function (Builder $ab) use ($attrSlug, $slugs): void {
                        $ab->where('attributes.slug', $attrSlug)
                            ->whereIn('attribute_product.attribute_value_id', function ($sub) use ($slugs): void {
                                $sub->select('id')->from('attribute_values')->whereIn('slug', $slugs);
                            });
                    })->orWhereHas('variants.attributeValues', function (Builder $vb) use ($attrSlug, $slugs): void {
                        $vb->whereIn('slug', $slugs)
                            ->whereHas('attribute', fn (Builder $ab) => $ab->where('slug', $attrSlug));
                    });
                });
            }
        }

        // Sorting
        $sort = is_string($filters['sort'] ?? null) ? $filters['sort'] : 'featured';
        match ($sort) {
            'newest' => $query->orderByDesc('published_at')->orderByDesc('id'),
            'price_asc' => $query->orderBy('base_price_pence'),
            'price_desc' => $query->orderByDesc('base_price_pence'),
            'rating' => $query->orderByDesc('rating_average')->orderByDesc('rating_count'),
            default => $query->orderByDesc('is_featured')->orderByDesc('published_at'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Get filterable attributes with their values for the sidebar.
     *
     * @return Collection<int, Attribute>
     */
    public function filterableAttributes(): Collection
    {
        return Attribute::query()
            ->where('is_filterable', true)
            ->with('values')
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Live search suggestions (cached 5 minutes).
     *
     * @return array{products: list<array{id: int, name: string, slug: string, price_pence: int, image_url: ?string}>, categories: list<array{id: int, name: string, slug: string}>}
     */
    public function suggestions(string $term): array
    {
        $clean = trim($term);

        if (mb_strlen($clean) < 2) {
            return ['products' => [], 'categories' => []];
        }

        $cacheKey = 'mamabari.search.suggestions.'.md5(mb_strtolower($clean));

        /** @var array{products: list<array{id: int, name: string, slug: string, price_pence: int, image_url: ?string}>, categories: list<array{id: int, name: string, slug: string}>} */
        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($clean): array {
            $productQuery = Product::query()
                ->active()
                ->with('media');

            $this->applySearch($productQuery, $clean);

            $products = $productQuery
                ->limit(5)
                ->get()
                ->map(static fn (Product $p): array => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'slug' => $p->slug,
                    'price_pence' => $p->base_price_pence,
                    'image_url' => $p->getFirstMediaUrl('gallery', 'thumb') ?: null,
                ])
                ->values()
                ->all();

            $categories = Category::query()
                ->active()
                ->where('name', 'like', '%'.$clean.'%')
                ->limit(3)
                ->get(['id', 'name', 'slug'])
                ->map(static fn (Category $c): array => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'slug' => $c->slug,
                ])
                ->values()
                ->all();

            return [
                'products' => $products,
                'categories' => $categories,
            ];
        });
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function applySearch(Builder $query, string $term): void
    {
        $tokens = preg_split('/\s+/', $term, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $booleanTerms = collect($tokens)
            ->map(static fn (string $t): string => preg_replace('/[^\p{L}\p{N}_-]/u', '', $t) ?? '')
            ->filter(static fn (string $t): bool => mb_strlen($t) >= 3)
            ->map(static fn (string $t): string => "+{$t}*")
            ->implode(' ');

        $query->where(function (Builder $q) use ($term, $booleanTerms): void {
            if ($booleanTerms !== '') {
                $q->whereRaw('MATCH(name, short_description, description) AGAINST(? IN BOOLEAN MODE)', [$booleanTerms])
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('brand', 'like', "%{$term}%")
                    ->orWhere('name', 'like', "%{$term}%");
            } else {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('brand', 'like', "%{$term}%");
            }
        });
    }

    /**
     * @return list<int>
     */
    private function descendantCategoryIds(Category $category): array
    {
        $ids = [$category->id];
        $children = $category->children()->pluck('id')->all();

        foreach ($children as $childId) {
            $ids[] = (int) $childId;
        }

        return $ids;
    }
}
