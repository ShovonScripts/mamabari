<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\SearchController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/search/suggestions', [SearchController::class, 'suggestions'])
        ->middleware('throttle:60,1')
        ->name('api.v1.search.suggestions');
});
