<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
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

        return Inertia::render('Home', [
            'categories' => $categories,
            'featuredProducts' => ProductCardResource::collection($featuredProducts)->resolve(),
        ]);
    }
}
