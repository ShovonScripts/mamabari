<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Services\SeoManagerService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SeoManager extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlassCircle;

    protected static string|UnitEnum|null $navigationGroup = 'SEO';

    protected static ?string $navigationLabel = 'SEO Manager';

    protected static ?string $title = 'SEO Manager';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.seo-manager';

    public string $activeTab = 'overview';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasRole('super_admin') || $user->can('manage_settings') || $user->can('manage_content'));
    }

    // Global Meta & Verification
    public string $seo_site_title = '';

    public string $seo_title_suffix = '';

    public string $seo_default_description = '';

    public string $seo_default_og_image = '';

    public string $seo_twitter_handle = '';

    public string $seo_organization_name = '';

    public string $seo_organization_logo = '';

    public string $seo_google_verification = '';

    public string $seo_bing_verification = '';

    public bool $seo_noindex_site = false;

    // Sitemap & Robots.txt
    public bool $seo_sitemap_include_categories = true;

    public bool $seo_sitemap_include_products = true;

    public bool $seo_sitemap_include_pages = true;

    public string $seo_robots_txt = '';

    public function mount(): void
    {
        $cfg = app(SeoManagerService::class)->getSettings();

        $this->seo_site_title = (string) $cfg['seo_site_title'];
        $this->seo_title_suffix = (string) $cfg['seo_title_suffix'];
        $this->seo_default_description = (string) $cfg['seo_default_description'];
        $this->seo_default_og_image = (string) $cfg['seo_default_og_image'];
        $this->seo_twitter_handle = (string) $cfg['seo_twitter_handle'];
        $this->seo_organization_name = (string) $cfg['seo_organization_name'];
        $this->seo_organization_logo = (string) $cfg['seo_organization_logo'];
        $this->seo_google_verification = (string) $cfg['seo_google_verification'];
        $this->seo_bing_verification = (string) $cfg['seo_bing_verification'];
        $this->seo_noindex_site = (bool) $cfg['seo_noindex_site'];

        $this->seo_sitemap_include_categories = (bool) $cfg['seo_sitemap_include_categories'];
        $this->seo_sitemap_include_products = (bool) $cfg['seo_sitemap_include_products'];
        $this->seo_sitemap_include_pages = (bool) $cfg['seo_sitemap_include_pages'];
        $this->seo_robots_txt = (string) $cfg['seo_robots_txt'];
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['overview', 'global', 'robots'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function saveGlobalSettings(): void
    {
        $this->validate([
            'seo_site_title' => ['required', 'string', 'max:120'],
            'seo_title_suffix' => ['nullable', 'string', 'max:40'],
            'seo_default_description' => ['nullable', 'string', 'max:320'],
            'seo_default_og_image' => ['nullable', 'string', 'max:255'],
            'seo_twitter_handle' => ['nullable', 'string', 'max:60'],
            'seo_organization_name' => ['required', 'string', 'max:120'],
            'seo_organization_logo' => ['nullable', 'string', 'max:255'],
            'seo_google_verification' => ['nullable', 'string', 'max:191'],
            'seo_bing_verification' => ['nullable', 'string', 'max:191'],
        ]);

        app(SeoManagerService::class)->saveSettings([
            'seo_site_title' => $this->seo_site_title,
            'seo_title_suffix' => $this->seo_title_suffix,
            'seo_default_description' => $this->seo_default_description,
            'seo_default_og_image' => $this->seo_default_og_image,
            'seo_twitter_handle' => $this->seo_twitter_handle,
            'seo_organization_name' => $this->seo_organization_name,
            'seo_organization_logo' => $this->seo_organization_logo,
            'seo_google_verification' => $this->seo_google_verification,
            'seo_bing_verification' => $this->seo_bing_verification,
            'seo_noindex_site' => $this->seo_noindex_site,
        ]);

        Notification::make()
            ->title('Global SEO settings saved')
            ->body('Meta tags, Open Graph defaults, and verification codes are now live on the storefront.')
            ->success()
            ->send();
    }

    public function saveRobotsAndSitemap(): void
    {
        app(SeoManagerService::class)->saveSettings([
            'seo_sitemap_include_categories' => $this->seo_sitemap_include_categories,
            'seo_sitemap_include_products' => $this->seo_sitemap_include_products,
            'seo_sitemap_include_pages' => $this->seo_sitemap_include_pages,
            'seo_robots_txt' => $this->seo_robots_txt,
        ]);

        $count = app(SeoManagerService::class)->regenerateSitemap();

        Notification::make()
            ->title('Robots.txt & Sitemap updated')
            ->body("Sitemap regenerated with {$count} indexed URLs.")
            ->success()
            ->send();
    }

    public function resetRobotsTxt(): void
    {
        $this->seo_robots_txt = app(SeoManagerService::class)->defaultRobotsTxt();
    }

    public function regenerateSitemapNow(): void
    {
        $count = app(SeoManagerService::class)->regenerateSitemap();

        Notification::make()
            ->title('Sitemap regenerated')
            ->body("Successfully cached {$count} URLs in /sitemap.xml.")
            ->success()
            ->send();
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('regenerateSitemap')
                ->label('Regenerate Sitemap')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('primary')
                ->action(fn () => $this->regenerateSitemapNow()),
            Action::make('manageRedirects')
                ->label('Manage Redirects')
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->color('gray')
                ->url('/admin/seo-redirects'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'audit' => app(SeoManagerService::class)->audit(),
            'siteUrl' => rtrim((string) config('app.url'), '/'),
        ];
    }
}
