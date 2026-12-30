<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Combo;
use App\Models\HomepageSection;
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

        // Keep the 4-column desktop grid balanced (4 or 8 items) when fewer than 8 featured products exist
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

        $heroBanner = Banner::query()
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

        return Inertia::render('Home', [
            'heroBanner' => $heroBanner,
            'categories' => $categories,
            'featuredProducts' => ProductCardResource::collection($featuredProducts)->resolve(),
            'featuredCombos' => $featuredCombos,
            'homepageSections' => $homepageSections,
        ]);
    }
}
