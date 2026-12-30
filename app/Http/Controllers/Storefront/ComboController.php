<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductType;
use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Models\Combo;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ComboController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    public function index(): Response
    {
        $combos = Combo::query()
            ->live()
            ->with(['items.product.media'])
            ->orderBy('sort_order')
            ->get()
            ->map(function (Combo $combo): array {
                $items = $combo->items->map(function ($item): ?array {
                    if ($item->product === null) {
                        return null;
                    }

                    return [
                        'id' => $item->id,
                        'quantity' => $item->quantity,
                        'name' => $item->product->name,
                        'slug' => $item->product->slug,
                        'price_pence' => $item->product->base_price_pence,
                        'image_url' => $item->product->getFirstMediaUrl('gallery', 'thumb') ?: null,
                    ];
                })->filter()->values()->all();

                return [
                    'id' => $combo->id,
                    'title' => $combo->title,
                    'slug' => $combo->slug,
                    'description' => $combo->description,
                    'image_url' => $combo->imageUrl(),
                    'combo_price_pence' => $combo->combo_price_pence,
                    'regular_total_pence' => $combo->regularTotalPence(),
                    'savings_pence' => $combo->savingsPence(),
                    'savings_percent' => $combo->savingsPercent(),
                    'is_featured' => $combo->is_featured,
                    'items' => $items,
                ];
            })
            ->values()
            ->all();

        return Inertia::render('Combos/Index', [
            'combos' => $combos,
        ]);
    }

    public function addToBasket(Request $request, string $slug): RedirectResponse
    {
        $combo = Combo::query()
            ->live()
            ->with(['items.product'])
            ->where('slug', $slug)
            ->firstOrFail();

        $cart = $this->cartService->resolveFromRequest($request);
        $added = 0;

        try {
            $added = DB::transaction(function () use ($combo, $cart): int {
                $count = 0;

                foreach ($combo->items as $item) {
                    if ($item->product === null) {
                        continue;
                    }

                    $variant = null;
                    if ($item->product->type === ProductType::Variable) {
                        $variant = $item->product->variants()
                            ->where('is_active', true)
                            ->where('stock_quantity', '>', 0)
                            ->orderBy('sort_order')
                            ->first();
                    }

                    $this->cartService->addItem($cart, $item->product, $variant, $item->quantity);
                    $count++;
                }

                return $count;
            });
        } catch (InsufficientStockException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($added === 0) {
            return back()->with('error', 'This combo currently has no available products.');
        }

        return redirect('/basket')->with('success', "Added \"{$combo->title}\" items to your basket.");
    }
}
