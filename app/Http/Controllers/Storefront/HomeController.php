<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\StorefrontCacheService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __construct(
        private readonly StorefrontCacheService $storefrontCache,
    ) {}

    public function __invoke(): Response
    {
        return Inertia::render('Home', $this->storefrontCache->homePayload());
    }
}
