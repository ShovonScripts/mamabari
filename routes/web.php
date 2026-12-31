<?php

declare(strict_types=1);

use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\DashboardController;
use App\Http\Controllers\Account\OrderController as AccountOrderController;
use App\Http\Controllers\Account\ReturnController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Storefront\BasketController;
use App\Http\Controllers\Storefront\BlogController;
use App\Http\Controllers\Storefront\CatalogueController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\ComboController;
use App\Http\Controllers\Storefront\ContactController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\NewsletterController;
use App\Http\Controllers\Storefront\OrderTrackingController;
use App\Http\Controllers\Storefront\PageController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\ReviewController;
use App\Http\Controllers\Storefront\SeoController;
use App\Http\Controllers\Storefront\WishlistController;
use App\Http\Controllers\Webhooks\StripeWebhookController;
use Illuminate\Support\Facades\Route;

// Storefront Catalogue
Route::get('/', HomeController::class)->name('home');
Route::get('/shop', [CatalogueController::class, 'index'])->name('shop');
Route::get('/category/{slug}', [CatalogueController::class, 'category'])->name('category.show');
Route::get('/brand/{slug}', [CatalogueController::class, 'brand'])->name('brand.show');
Route::get('/search', [CatalogueController::class, 'search'])->name('search');
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/product/{slug}', [ProductController::class, 'show'])->name('product.show');
Route::get('/combos', [ComboController::class, 'index'])->name('combos.index');
Route::post('/combos/{slug}/add', [ComboController::class, 'addToBasket'])->middleware('throttle:20,1')->name('combos.add');

// Basket (Guest + Authenticated)
Route::get('/basket', [BasketController::class, 'index'])->name('basket.index');
Route::post('/basket/items', [BasketController::class, 'store'])->name('basket.items.store');
Route::patch('/basket/items/{item}', [BasketController::class, 'update'])->name('basket.items.update');
Route::delete('/basket/items/{item}', [BasketController::class, 'destroy'])->name('basket.items.destroy');
Route::post('/basket/coupon', [BasketController::class, 'applyCoupon'])->middleware('throttle:15,1')->name('basket.coupon.apply');
Route::delete('/basket/coupon', [BasketController::class, 'removeCoupon'])->name('basket.coupon.remove');

// Checkout & Order Tracking
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:15,1')->name('checkout.store');
Route::get('/checkout/complete', [CheckoutController::class, 'complete'])->name('checkout.complete');
Route::get('/checkout/status/{number}', [CheckoutController::class, 'status'])->middleware('throttle:30,1')->name('checkout.status');
Route::get('/track-order', [OrderTrackingController::class, 'index'])->name('orders.track');
Route::post('/track-order', [OrderTrackingController::class, 'lookup'])->middleware('throttle:10,1')->name('orders.track.lookup');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');

// Stripe Webhook (CSRF-exempt)
Route::post('/webhooks/stripe', StripeWebhookController::class)->name('webhooks.stripe');

// Content, Contact & Newsletter
Route::get('/pages/{slug}', [PageController::class, 'show'])->name('pages.show');
Route::get('/about', [PageController::class, 'show'])->defaults('slug', 'about');
Route::get('/delivery-information', [PageController::class, 'show'])->defaults('slug', 'delivery-information');
Route::get('/returns-policy', [PageController::class, 'show'])->defaults('slug', 'returns-policy');
Route::get('/privacy-policy', [PageController::class, 'show'])->defaults('slug', 'privacy-policy');
Route::get('/terms-and-conditions', [PageController::class, 'show'])->defaults('slug', 'terms-and-conditions');
Route::get('/cookie-policy', [PageController::class, 'show'])->defaults('slug', 'cookie-policy');
Route::get('/faq', [PageController::class, 'show'])->defaults('slug', 'faq');

Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');

Route::post('/newsletter', [NewsletterController::class, 'subscribe'])->middleware('throttle:5,1')->name('newsletter.subscribe');
Route::get('/newsletter/confirm/{token}', [NewsletterController::class, 'confirm'])->name('newsletter.confirm');
Route::get('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');

// Authentication
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Email Verification
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    // Wishlist
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

    // Customer Account
    Route::prefix('account')->name('account.')->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::patch('/profile', [DashboardController::class, 'updateProfile'])->name('profile.update');
        Route::get('/export-data', [DashboardController::class, 'exportData'])->middleware('throttle:5,1')->name('export-data');
        Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
        Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
        Route::patch('/addresses/{address}', [AddressController::class, 'update'])->name('addresses.update');
        Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
        Route::get('/orders', [AccountOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{number}', [AccountOrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{number}/invoice', [AccountOrderController::class, 'invoice'])->name('orders.invoice');
        Route::post('/orders/{number}/returns', [ReturnController::class, 'store'])->middleware('throttle:10,1')->name('orders.returns.store');
    });

    // Product Reviews
    Route::post('/products/{slug}/reviews', [ReviewController::class, 'store'])->middleware('throttle:10,1')->name('products.reviews.store');
});
