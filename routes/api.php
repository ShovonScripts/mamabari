<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\ShippingQuoteController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class)
        ->middleware('throttle:60,1')
        ->name('api.v1.health');

    Route::get('/search/suggestions', [SearchController::class, 'suggestions'])
        ->middleware('throttle:60,1')
        ->name('api.v1.search.suggestions');

    Route::get('/shipping/quote', ShippingQuoteController::class)
        ->middleware([
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            'throttle:60,1',
        ])
        ->name('api.v1.shipping.quote');
});
