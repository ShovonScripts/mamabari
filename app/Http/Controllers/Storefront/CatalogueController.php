<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Category;
use App\Services\CatalogueQueryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogueController extends Controller
{
    public function __construct(
        private readonly CatalogueQueryService $catalogue,
    ) {}

    public function index(Request $request): Response
    {
        return $this->renderListing($request, null, 'Shop All');
    }

    public function category(Request $request, string $slug): Response
    {
        $category = Category::query()
            ->active()
            ->with(['parent:id,name,slug', 'children' => fn ($q) => $q->active()->orderBy('sort_order')])
            ->where('slug', $slug)
            ->firstOrFail();

        return $this->renderListing($request, $category, $category->name);
    }

    public function brand(Request $request, string $slug): Response
    {
        $brand = Brand::query()
            ->where('is_active', true)
            ->where('slug', $slug)
            ->firstOrFail();

        $request->merge(['brand' => $brand->slug]);

        return $this->renderListing($request, null, $brand->name);
    }

    public function search(Request $request): Response
    {
        $term = trim((string) $request->query('q', ''));

        return $this->renderListing($request, null, $term !== '' ? "Search: {$term}" : 'Search');
    }

    private function renderListing(Request $request, ?Category $category, string $title): Response
    {
        $filters = $request->only(['q', 'category', 'brand', 'min_price', 'max_price', 'in_stock', 'on_sale', 'rating', 'sort', 'attr']);
        $paginator = $this->catalogue->list($filters, $category);

        $categories = Category::query()
            ->active()
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->active()->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug']);

        $filterableAttributes = $this->catalogue->filterableAttributes()->map(fn (Attribute $attr): array => [
            'id' => $attr->id,
            'name' => $attr->name,
            'slug' => $attr->slug,
            'values' => $attr->values->map(fn ($v): array => [
                'id' => $v->id,
                'value' => $v->value,
                'slug' => $v->slug,
                'colour_hex' => $v->colour_hex,
            ])->values()->all(),
        ])->values()->all();

        return Inertia::render('Shop/Index', [
            'title' => $title,
            'category' => $category ? [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'parent' => $category->parent ? [
                    'name' => $category->parent->name,
                    'slug' => $category->parent->slug,
                ] : null,
                'children' => $category->children->map(fn (Category $c): array => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'slug' => $c->slug,
                ])->values()->all(),
            ] : null,
            'products' => [
                'data' => ProductCardResource::collection($paginator->items())->resolve(),
                'links' => $paginator->linkCollection()->toArray(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'categories' => $categories,
            'filterableAttributes' => $filterableAttributes,
            'filters' => $filters,
        ]);
    }
}
