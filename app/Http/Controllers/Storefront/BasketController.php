<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidCouponException;
use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BasketController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    public function index(Request $request): Response
    {
        $cart = $this->cartService->findFromRequest($request);
        $warnings = $cart !== null ? $this->cartService->validateAndSync($cart) : [];

        return Inertia::render('Basket/Index', [
            'warnings' => $warnings,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $product = Product::query()->findOrFail($validated['product_id']);
        $variant = ! empty($validated['variant_id'])
            ? ProductVariant::query()->findOrFail($validated['variant_id'])
            : null;

        $cart = $this->cartService->resolveFromRequest($request);

        try {
            $this->cartService->addItem($cart, $product, $variant, (int) $validated['quantity']);
        } catch (InsufficientStockException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$product->name} added to your basket.");
    }

    public function update(Request $request, CartItem $item): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:50'],
        ]);

        $cart = $this->cartService->findFromRequest($request);
        if ($cart === null || $item->cart_id !== $cart->id) {
            abort(403);
        }

        try {
            $this->cartService->updateQuantity($cart, $item, (int) $validated['quantity']);
        } catch (InsufficientStockException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Basket updated.');
    }

    public function destroy(Request $request, CartItem $item): RedirectResponse
    {
        $cart = $this->cartService->findFromRequest($request);
        if ($cart === null || $item->cart_id !== $cart->id) {
            abort(403);
        }

        $this->cartService->removeItem($cart, $item);

        return back()->with('success', 'Item removed from your basket.');
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        $cart = $this->cartService->resolveFromRequest($request);

        try {
            $coupon = $this->cartService->applyCoupon($cart, $validated['code'], $request->user());
        } catch (InvalidCouponException $e) {
            return back()->withErrors(['code' => $e->getMessage()])->with('error', $e->getMessage());
        }

        return back()->with('success', "Voucher {$coupon->code} applied.");
    }

    public function removeCoupon(Request $request): RedirectResponse
    {
        $cart = $this->cartService->resolveFromRequest($request);
        $this->cartService->removeCoupon($cart);

        return back()->with('success', 'Voucher removed.');
    }
}
