<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Banner;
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
            'popupBanner' => function (): ?array {
                $banner = Banner::query()
                    ->live()
                    ->where('placement', 'popup')
                    ->whereNotNull('image')
                    ->orderBy('sort_order')
                    ->first();

                if ($banner === null || empty($banner->image)) {
                    return null;
                }

                $imageUrl = str_starts_with($banner->image, 'http://') || str_starts_with($banner->image, 'https://') || str_starts_with($banner->image, '/')
                    ? $banner->image
                    : asset('storage/'.$banner->image);

                return [
                    'id' => $banner->id,
                    'title' => $banner->title,
                    'subtitle' => $banner->subtitle,
                    'cta_label' => $banner->cta_label,
                    'cta_url' => $banner->cta_url,
                    'image_url' => $imageUrl,
                    'version' => $banner->updated_at->timestamp ?? 1,
                ];
            },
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
