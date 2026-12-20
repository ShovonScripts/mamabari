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
use Filament\Widgets\AccountWidget;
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
                '<div style="display:flex;flex-direction:column;align-items:center;line-height:1.1;">'.
                '<span style="font-family:Georgia,serif;font-size:1.55rem;font-weight:700;color:#0B5D3B;letter-spacing:-0.01em;">Mamabari</span>'.
                '<span style="font-size:0.72rem;font-weight:600;color:#A84A2C;margin-top:2px;">মামাবাড়ি · Admin Portal</span>'.
                '</div>',
            ))
            ->darkMode(false)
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
                fn (): HtmlString => new HtmlString(<<<'HTML'
<style>
    .fi-simple-layout {
        background-color: #26145C !important;
        background-image: url('/images/hero-nakshi-bg.jpg') !important;
        background-repeat: repeat !important;
        background-size: 960px auto !important;
    }
    .fi-simple-main {
        background-color: #FFFDF8 !important;
        border: 2px solid rgba(232, 197, 110, 0.75) !important;
        border-radius: 1rem !important;
        box-shadow: 0 24px 48px -12px rgba(15, 7, 38, 0.55) !important;
    }
    .fi-simple-header-heading {
        font-family: Georgia, serif !important;
        color: #1C1917 !important;
    }
    .fi-body {
        background-color: #F6EFE2;
    }
    .fi-sidebar {
        background-color: #FFFDF8;
        border-right: 1px solid #E3D5BE;
    }
</style>
HTML),
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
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
