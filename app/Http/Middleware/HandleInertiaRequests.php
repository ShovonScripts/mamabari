<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\CartService;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $cartService = app(CartService::class);
        $cart = $cartService->resolveFromRequest($request);

        $wishlistProductIds = $user !== null
            ? $user->wishlists()->pluck('product_id')->all()
            : [];

        $settings = app(SettingsService::class);

        return [
            ...parent::share($request),
            'announcementBar' => (bool) $settings->get('announcement_bar_enabled', true)
                ? (string) $settings->get('announcement_bar_text', 'Free UK delivery on orders over £60 · Dispatched from London')
                : null,
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified' => $user->hasVerifiedEmail(),
                ] : null,
            ],
            'basket' => fn () => $cartService->summary($cart, $user),
            'wishlistIds' => $wishlistProductIds,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
