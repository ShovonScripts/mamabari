<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Banner;
use App\Services\CartService;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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
        $settings = app(SettingsService::class);

        return [
            ...parent::share($request),
            'announcementBar' => (bool) $settings->get('announcement_bar_enabled', true)
                ? (string) $settings->get('announcement_bar_text', 'Free UK delivery on orders over £60 · Dispatched from London')
                : null,
            'store' => fn (): array => [
                'legal_name' => (string) $settings->get('store_legal_name', 'Mamabari Ltd'),
                'address' => (string) $settings->get('store_address', '14 Brick Lane, London, E1 6RF, United Kingdom'),
                'free_shipping_threshold_pence' => is_numeric($threshold = $settings->get('free_shipping_threshold_pence', 6000)) ? (int) $threshold : 6000,
            ],
            'popupBanner' => function (): ?array {
                /** @var array{banner: ?array<string, mixed>} $cached */
                $cached = Cache::remember(
                    Banner::POPUP_CACHE_KEY,
                    now()->addMinutes(5),
                    static function (): array {
                        $banner = Banner::query()
                            ->live()
                            ->where('placement', 'popup')
                            ->whereNotNull('image')
                            ->orderBy('sort_order')
                            ->first();

                        if ($banner === null || empty($banner->image)) {
                            return ['banner' => null];
                        }

                        $imageUrl = str_starts_with($banner->image, 'http://') || str_starts_with($banner->image, 'https://') || str_starts_with($banner->image, '/')
                            ? $banner->image
                            : '/storage/'.ltrim($banner->image, '/');

                        return [
                            'banner' => [
                                'id' => $banner->id,
                                'title' => $banner->title,
                                'subtitle' => $banner->subtitle,
                                'cta_label' => $banner->cta_label,
                                'cta_url' => $banner->cta_url,
                                'image_url' => $imageUrl,
                                'version' => $banner->updated_at->timestamp ?? 1,
                            ],
                        ];
                    },
                );

                return $cached['banner'];
            },
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified' => $user->hasVerifiedEmail(),
                ] : null,
            ],
            'basket' => fn (): array => ($cart = $cartService->findFromRequest($request)) !== null
                ? $cartService->summary($cart, $user)
                : $cartService->emptySummary(),
            'wishlistIds' => fn (): array => $user !== null
                ? $user->wishlists()->pluck('product_id')->all()
                : [],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
