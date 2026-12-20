<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\SeoManagerService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    public function __construct(
        private readonly SeoManagerService $seoManager,
    ) {}

    public function sitemap(): Response
    {
        $xml = Cache::remember(
            SeoManagerService::SITEMAP_CACHE_KEY,
            now()->addHour(),
            fn (): string => $this->seoManager->buildSitemapXml(),
        );

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(): Response
    {
        return response(
            $this->seoManager->getRobotsTxt(),
            200,
            ['Content-Type' => 'text/plain'],
        );
    }
}
