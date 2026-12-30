<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BlogPost;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\SeoRedirect;
use Illuminate\Support\Facades\Cache;

class SeoManagerService
{
    public const SITEMAP_CACHE_KEY = 'mamabari.sitemap.xml';

    public const SITEMAP_GENERATED_AT_KEY = 'mamabari.sitemap.generated_at';

    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'seo_site_title' => 'Mamabari – Bangladeshi Clothing, Books & Handicrafts UK',
            'seo_title_suffix' => '| Mamabari',
            'seo_default_description' => 'Discover authentic Bangladeshi Jamdani sarees, Bengali books, Nakshi Kantha handicrafts, and single-estate Sylheti teas delivered across the UK from London.',
            'seo_default_og_image' => '/images/hero-nakshi-bg.jpg',
            'seo_twitter_handle' => '',
            'seo_organization_name' => 'Mamabari',
            'seo_organization_logo' => '/images/hero-nakshi-bg.jpg',
            'seo_google_verification' => '',
            'seo_bing_verification' => '',
            'seo_noindex_site' => false,
            'seo_sitemap_include_categories' => true,
            'seo_sitemap_include_products' => true,
            'seo_sitemap_include_pages' => true,
            'seo_robots_txt' => $this->defaultRobotsTxt(),
        ];
    }

    public function defaultRobotsTxt(): string
    {
        $sitemapUrl = rtrim((string) config('app.url'), '/').'/sitemap.xml';

        return implode("\n", [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /account',
            'Disallow: /basket',
            'Disallow: /checkout',
            'Disallow: /api/',
            '',
            "Sitemap: {$sitemapUrl}",
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        $values = [];
        foreach ($this->defaults() as $key => $default) {
            $values[$key] = $this->settings->get($key, $default);
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveSettings(array $data): void
    {
        $defaults = $this->defaults();

        foreach ($defaults as $key => $default) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];
            if (is_bool($default)) {
                $this->settings->set($key, (bool) $value, 'seo');
            } else {
                $this->settings->set($key, trim((string) $value), 'seo');
            }
        }

        Cache::forget(self::SITEMAP_CACHE_KEY);
    }

    public function buildSitemapXml(): string
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $cfg = $this->getSettings();

        $urls = [
            ['loc' => "{$baseUrl}/", 'priority' => '1.0'],
            ['loc' => "{$baseUrl}/shop", 'priority' => '0.9'],
            ['loc' => "{$baseUrl}/contact", 'priority' => '0.5'],
        ];

        if ((bool) $cfg['seo_sitemap_include_categories']) {
            foreach (Category::query()->active()->get(['slug', 'updated_at']) as $category) {
                $urls[] = [
                    'loc' => "{$baseUrl}/category/{$category->slug}",
                    'lastmod' => $category->updated_at?->toAtomString(),
                    'priority' => '0.8',
                ];
            }
        }

        if ((bool) $cfg['seo_sitemap_include_products']) {
            foreach (Product::query()->active()->get(['slug', 'updated_at']) as $product) {
                $urls[] = [
                    'loc' => "{$baseUrl}/product/{$product->slug}",
                    'lastmod' => $product->updated_at?->toAtomString(),
                    'priority' => '0.8',
                ];
            }
        }

        if ((bool) $cfg['seo_sitemap_include_pages']) {
            foreach (Page::query()->where('is_published', true)->get(['slug', 'updated_at']) as $page) {
                $urls[] = [
                    'loc' => "{$baseUrl}/pages/{$page->slug}",
                    'lastmod' => $page->updated_at?->toAtomString(),
                    'priority' => '0.4',
                ];
            }
        }

        foreach (Brand::query()->where('is_active', true)->get(['slug', 'updated_at']) as $brand) {
            $urls[] = [
                'loc' => "{$baseUrl}/brand/{$brand->slug}",
                'lastmod' => $brand->updated_at?->toAtomString(),
                'priority' => '0.7',
            ];
        }

        $urls[] = ['loc' => "{$baseUrl}/blog", 'priority' => '0.7'];

        foreach (BlogPost::query()->published()->get(['slug', 'updated_at']) as $post) {
            $urls[] = [
                'loc' => "{$baseUrl}/blog/{$post->slug}",
                'lastmod' => $post->updated_at?->toAtomString(),
                'priority' => '0.7',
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
    }

    public function regenerateSitemap(): int
    {
        Cache::forget(self::SITEMAP_CACHE_KEY);
        $xml = $this->buildSitemapXml();
        Cache::put(self::SITEMAP_CACHE_KEY, $xml, now()->addHour());
        Cache::put(self::SITEMAP_GENERATED_AT_KEY, now('Europe/London')->format('j M Y, H:i'), now()->addDays(7));

        return substr_count($xml, '<url>');
    }

    public function getRobotsTxt(): string
    {
        $cfg = $this->getSettings();

        if ((bool) $cfg['seo_noindex_site']) {
            return "User-agent: *\nDisallow: /";
        }

        $custom = trim((string) $cfg['seo_robots_txt']);

        return $custom !== '' ? $custom : $this->defaultRobotsTxt();
    }

    /**
     * @return array<string, mixed>
     */
    public function audit(): array
    {
        $products = Product::query()->active()->get(['id', 'name', 'slug', 'meta_title', 'meta_description']);
        $categories = Category::query()->active()->get(['id', 'name', 'slug', 'meta_title', 'meta_description']);
        $pages = Page::query()->where('is_published', true)->get(['id', 'title', 'slug', 'meta_title', 'meta_description']);

        $productIssues = [];
        foreach ($products as $product) {
            $problems = $this->checkMeta($product->meta_title, $product->meta_description);
            if ($problems !== []) {
                $productIssues[] = [
                    'id' => $product->id,
                    'label' => $product->name,
                    'slug' => '/product/'.$product->slug,
                    'edit_url' => "/admin/products/{$product->id}/edit",
                    'problems' => $problems,
                ];
            }
        }

        $categoryIssues = [];
        foreach ($categories as $category) {
            $problems = $this->checkMeta($category->meta_title, $category->meta_description);
            if ($problems !== []) {
                $categoryIssues[] = [
                    'id' => $category->id,
                    'label' => $category->name,
                    'slug' => '/category/'.$category->slug,
                    'edit_url' => "/admin/categories/{$category->id}/edit",
                    'problems' => $problems,
                ];
            }
        }

        $pageIssues = [];
        foreach ($pages as $page) {
            $problems = $this->checkMeta($page->meta_title, $page->meta_description);
            if ($problems !== []) {
                $pageIssues[] = [
                    'id' => $page->id,
                    'label' => $page->title,
                    'slug' => '/pages/'.$page->slug,
                    'edit_url' => "/admin/pages/{$page->id}/edit",
                    'problems' => $problems,
                ];
            }
        }

        $totalEntities = $products->count() + $categories->count() + $pages->count();
        $entitiesWithIssues = count($productIssues) + count($categoryIssues) + count($pageIssues);

        $score = $totalEntities > 0
            ? (int) round((($totalEntities - $entitiesWithIssues) / $totalEntities) * 100)
            : 100;

        $cfg = $this->getSettings();
        $globalAlerts = [];
        if ((bool) $cfg['seo_noindex_site']) {
            $globalAlerts[] = 'Search engine indexing is currently BLOCKED (staging noindex mode is active).';
        }
        if (trim((string) $cfg['seo_default_description']) === '') {
            $globalAlerts[] = 'Default meta description is empty.';
        }
        if (trim((string) $cfg['seo_google_verification']) === '') {
            $globalAlerts[] = 'Google Search Console verification code is not configured yet.';
        }

        $sitemapUrlsCount = 3
            + ((bool) $cfg['seo_sitemap_include_categories'] ? $categories->count() : 0)
            + ((bool) $cfg['seo_sitemap_include_products'] ? $products->count() : 0)
            + ((bool) $cfg['seo_sitemap_include_pages'] ? $pages->count() : 0);

        $activeRedirects = SeoRedirect::query()->where('is_active', true)->count();
        $totalRedirectHits = (int) SeoRedirect::query()->sum('hits');
        $generatedAt = Cache::get(self::SITEMAP_GENERATED_AT_KEY);

        return [
            'score' => max(0, min(100, $score)),
            'total_entities' => $totalEntities,
            'entities_with_issues' => $entitiesWithIssues,
            'products_count' => $products->count(),
            'categories_count' => $categories->count(),
            'pages_count' => $pages->count(),
            'sitemap_urls_count' => $sitemapUrlsCount,
            'sitemap_generated_at' => is_string($generatedAt) ? $generatedAt : 'Auto (cached 1h)',
            'active_redirects' => $activeRedirects,
            'total_redirect_hits' => $totalRedirectHits,
            'product_issues' => $productIssues,
            'category_issues' => $categoryIssues,
            'page_issues' => $pageIssues,
            'global_alerts' => $globalAlerts,
        ];
    }

    /**
     * @return list<string>
     */
    private function checkMeta(?string $title, ?string $description): array
    {
        $problems = [];
        $t = trim((string) $title);
        $d = trim((string) $description);

        if ($t === '') {
            $problems[] = 'Missing meta title';
        } elseif (mb_strlen($t) > 60) {
            $problems[] = 'Meta title > 60 chars';
        } elseif (mb_strlen($t) < 15) {
            $problems[] = 'Meta title too short';
        }

        if ($d === '') {
            $problems[] = 'Missing meta description';
        } elseif (mb_strlen($d) > 160) {
            $problems[] = 'Meta description > 160 chars';
        } elseif (mb_strlen($d) < 50) {
            $problems[] = 'Meta description too short';
        }

        return $problems;
    }
}
