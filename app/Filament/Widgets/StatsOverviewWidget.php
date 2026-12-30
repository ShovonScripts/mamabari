<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReturnStatus;
use App\Enums\ReviewStatus;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Review;
use App\Models\User;
use App\Services\ReportService;
use App\Support\Money;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $summary30d = app(ReportService::class)->salesSummary(now()->subDays(30), now());
        $todayRevenuePence = (int) Order::query()
            ->whereIn('payment_status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value])
            ->whereDate('placed_at', today())
            ->sum('total_pence');

        $totalOrders = Order::query()->count();
        $unshipped = Order::query()
            ->whereIn('status', [OrderStatus::Paid->value, OrderStatus::Confirmed->value, OrderStatus::Processing->value, OrderStatus::Packed->value])
            ->count();
        $lowStock = Product::query()
            ->where('track_inventory', true)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->count();
        $nearExpiry = ProductBatch::query()
            ->where('status', 'active')
            ->where('quantity', '>', 0)
            ->where(fn ($q) => $q
                ->whereBetween('use_by_date', [today(), today()->addDays(30)])
                ->orWhereBetween('best_before_date', [today(), today()->addDays(30)]))
            ->count();

        $pendingReviews = Review::query()->where('status', ReviewStatus::Pending->value)->count();
        $openReturns = OrderReturn::query()->whereIn('status', [ReturnStatus::Requested->value, ReturnStatus::Approved->value])->count();
        $customersCount = User::query()->count();
        $newCustomers30d = User::query()->where('created_at', '>=', now()->subDays(30))->count();
        $confirmedSubscribers = NewsletterSubscriber::query()->whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->count();

        return [
            Stat::make('Revenue (30 days)', Money::ofPence($summary30d['revenue_pence'])->format())
                ->description('Today: '.Money::ofPence($todayRevenuePence)->format()." · {$summary30d['orders_count']} paid")
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success'),
            Stat::make('Average Order Value', Money::ofPence($summary30d['average_order_value_pence'])->format())
                ->description("Total orders: {$totalOrders}")
                ->descriptionIcon(Heroicon::OutlinedArrowTrendingUp)
                ->color('primary'),
            Stat::make('Awaiting Dispatch', (string) $unshipped)
                ->description("{$openReturns} open returns · {$pendingReviews} reviews")
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($unshipped > 0 ? 'warning' : 'success'),
            Stat::make('Customers', (string) $customersCount)
                ->description("+{$newCustomers30d} (30d) · {$confirmedSubscribers} subscribers")
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->color('info'),
            Stat::make('Low Stock Items', (string) $lowStock)
                ->description('Products at or below threshold')
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                ->color($lowStock > 0 ? 'danger' : 'success'),
            Stat::make('Near Expiry Batches', (string) $nearExpiry)
                ->description('Expiring within 30 days')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color($nearExpiry > 0 ? 'warning' : 'success'),
        ];
    }
}
