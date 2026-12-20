<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Enums\ReviewStatus;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Product;
use App\Models\Review;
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
        $summary = app(ReportService::class)->salesSummary(now()->subDays(30), now());
        $unshipped = Order::query()->whereIn('status', [OrderStatus::Paid->value, OrderStatus::Processing->value])->count();
        $lowStock = Product::query()->where('track_inventory', true)->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count();
        $pendingReviews = Review::query()->where('status', ReviewStatus::Pending->value)->count();
        $openReturns = OrderReturn::query()->whereIn('status', [ReturnStatus::Requested->value, ReturnStatus::Approved->value])->count();

        return [
            Stat::make('Revenue (30 days)', Money::ofPence($summary['revenue_pence'])->format())
                ->description("{$summary['orders_count']} paid orders")
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success'),
            Stat::make('Average Order Value', Money::ofPence($summary['average_order_value_pence'])->format())
                ->description('Last 30 days')
                ->descriptionIcon(Heroicon::OutlinedArrowTrendingUp)
                ->color('primary'),
            Stat::make('Needs Dispatch', (string) $unshipped)
                ->description('Paid / processing orders')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($unshipped > 0 ? 'warning' : 'success'),
            Stat::make('Low Stock Items', (string) $lowStock)
                ->description("{$pendingReviews} reviews · {$openReturns} returns")
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                ->color($lowStock > 0 ? 'danger' : 'success'),
        ];
    }
}
