<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Combo;
use App\Models\ComboItem;
use App\Models\HomepageSection;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\ShippingZonePostcode;
use App\Policies\ActivityPolicy;
use App\Services\MailConfigService;
use App\Services\Payment\PaymentGateway;
use App\Services\Payment\StripeGateway;
use App\Services\SettingsService;
use App\Services\StorefrontCacheService;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
        $this->app->singleton(StorefrontCacheService::class);
        $this->app->bind(PaymentGateway::class, StripeGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::shouldBeStrict(! app()->isProduction());
        Gate::policy(Activity::class, ActivityPolicy::class);

        DB::whenQueryingForLongerThan(500, static function (Connection $connection): void {
            Log::warning('Database connection exceeded slow query threshold', [
                'connection' => $connection->getName(),
                'elapsed_ms' => round($connection->totalQueryDuration(), 2),
            ]);
        });

        $this->registerStorefrontCacheInvalidation();
        $this->app->make(MailConfigService::class)->applyRuntimeConfig();
    }

    private function registerStorefrontCacheInvalidation(): void
    {
        $bustHome = fn () => $this->app->make(StorefrontCacheService::class)->forgetHome();
        $bustCatalogue = fn () => $this->app->make(StorefrontCacheService::class)->forgetCatalogue();
        $bustShipping = fn () => $this->app->make(StorefrontCacheService::class)->forgetShipping();

        foreach ([Product::class, ProductVariant::class, Combo::class, ComboItem::class, Banner::class, HomepageSection::class] as $model) {
            $model::saved($bustHome);
            $model::deleted($bustHome);
        }

        foreach ([Category::class, Attribute::class, AttributeValue::class] as $model) {
            $model::saved($bustCatalogue);
            $model::deleted($bustCatalogue);
        }

        foreach ([ShippingZone::class, ShippingMethod::class, ShippingRate::class, ShippingZonePostcode::class] as $model) {
            $model::saved($bustShipping);
            $model::deleted($bustShipping);
        }
    }
}
