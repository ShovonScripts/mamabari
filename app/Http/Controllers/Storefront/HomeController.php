<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $categories = Category::query()
            ->active()
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'description', 'image']);

        $featuredProducts = Product::query()
            ->active()
            ->featured()
            ->with(['category', 'media', 'variants' => fn ($q) => $q->where('is_active', true)])
            ->orderByDesc('published_at')
            ->limit(8)
            ->get();

        $heroBanner = Banner::query()
            ->live()
            ->where('placement', 'hero')
            ->orderBy('sort_order')
            ->first(['id', 'title', 'subtitle', 'cta_label', 'cta_url', 'image']);

        return Inertia::render('Home', [
            'heroBanner' => $heroBanner,
            'categories' => $categories,
            'featuredProducts' => ProductCardResource::collection($featuredProducts)->resolve(),
        ]);
    }
}
