<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WishlistController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $productIds = $user->wishlists()->pluck('product_id')->all();
        $products = Product::query()
            ->active()
            ->with(['category', 'media', 'variants' => fn ($q) => $q->where('is_active', true)])
            ->whereIn('id', $productIds)
            ->get();

        return Inertia::render('Wishlist/Index', [
            'products' => ProductCardResource::collection($products)->resolve(),
        ]);
    }

    public function toggle(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            return redirect('/login');
        }

        $existing = Wishlist::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();

            return back()->with('success', 'Removed from your wishlist.');
        }

        Wishlist::query()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        return back()->with('success', 'Saved to your wishlist.');
    }
}
