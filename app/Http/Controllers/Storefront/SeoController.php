<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $xml = Cache::remember('mamabari.sitemap.xml', now()->addHour(), function (): string {
            $baseUrl = rtrim((string) config('app.url'), '/');
            $urls = [
                ['loc' => "{$baseUrl}/", 'priority' => '1.0'],
                ['loc' => "{$baseUrl}/shop", 'priority' => '0.9'],
                ['loc' => "{$baseUrl}/contact", 'priority' => '0.5'],
            ];

            foreach (Category::query()->active()->get(['slug', 'updated_at']) as $category) {
                $urls[] = [
                    'loc' => "{$baseUrl}/category/{$category->slug}",
                    'lastmod' => $category->updated_at?->toAtomString(),
                    'priority' => '0.8',
                ];
            }

            foreach (Product::query()->active()->get(['slug', 'updated_at']) as $product) {
                $urls[] = [
                    'loc' => "{$baseUrl}/product/{$product->slug}",
                    'lastmod' => $product->updated_at?->toAtomString(),
                    'priority' => '0.8',
                ];
            }

            foreach (Page::query()->where('is_published', true)->get(['slug', 'updated_at']) as $page) {
                $urls[] = [
                    'loc' => "{$baseUrl}/pages/{$page->slug}",
                    'lastmod' => $page->updated_at?->toAtomString(),
                    'priority' => '0.4',
                ];
            }

            $lines = ['<?xml version="1.0" encoding="UTF-8"?>'];
            $lines[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

            foreach ($urls as $entry) {
                $lines[] = '  <url>';
                $lines[] = '    <loc>'.e($entry['loc']).'</loc>';
                if (! empty($entry['lastmod'])) {
                    $lines[] = '    <lastmod>'.$entry['lastmod'].'</lastmod>';
                }
                $lines[] = '    <priority>'.$entry['priority'].'</priority>';
                $lines[] = '  </url>';
            }

            $lines[] = '</urlset>';

            return implode("\n", $lines);
        });

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(): Response
    {
        $sitemapUrl = rtrim((string) config('app.url'), '/').'/sitemap.xml';

        $content = implode("\n", [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /account',
            'Disallow: /basket',
            'Disallow: /checkout',
            'Disallow: /api/',
            '',
            "Sitemap: {$sitemapUrl}",
        ]);

        return response($content, 200, ['Content-Type' => 'text/plain']);
    }
}
