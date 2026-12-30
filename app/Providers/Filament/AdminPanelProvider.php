<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('Mamabari Admin')
            ->brandLogo(fn (): HtmlString => new HtmlString(
                '<div class="mb-brand-wrap">'.
                '<span class="mb-brand-mark">M</span>'.
                '<span class="mb-brand-text">'.
                '<span class="mb-brand-name">Mamabari</span>'.
                '<span class="mb-brand-sub">মামাবাড়ি · Admin</span>'.
                '</span>'.
                '</div>',
            ))
            ->brandLogoHeight('2.5rem')
            ->darkMode(false)
            ->spa()
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16.5rem')
            ->navigationGroups([
                'Sales',
                'Catalogue',
                'Inventory',
                'Customers',
                'Marketing',
                'SEO',
                'Settings',
                'System',
            ])
            ->login()
            ->profile()
            ->multiFactorAuthentication([
                AppAuthentication::make()
                    ->recoverable(),
            ])
            ->colors([
                'primary' => Color::hex('#0B5D3B'),
                'warning' => Color::hex('#C9932B'),
                'danger' => Color::hex('#B92B27'),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                function (): HtmlString {
                    $cssPath = public_path('css/mamabari-admin.css');
                    $version = is_file($cssPath) ? (string) filemtime($cssPath) : '1';
                    $url = e(asset('css/mamabari-admin.css').'?v='.$version);

                    return new HtmlString('<link rel="stylesheet" href="'.$url.'">');
                },
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
