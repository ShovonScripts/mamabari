<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\MailConfigService;
use App\Services\Payment\PaymentGateway;
use App\Services\Payment\StripeGateway;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
        $this->app->bind(PaymentGateway::class, StripeGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::shouldBeStrict(! app()->isProduction());
        $this->app->make(MailConfigService::class)->applyRuntimeConfig();
    }
}
