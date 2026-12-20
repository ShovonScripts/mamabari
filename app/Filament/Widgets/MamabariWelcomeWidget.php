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
use Filament\Widgets\Widget;

class MamabariWelcomeWidget extends Widget
{
    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.welcome-banner';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $hour = (int) now('Europe/London')->format('H');
        $greeting = match (true) {
            $hour < 12 => 'Good morning',
            $hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };

        $userName = auth()->user()->name ?? 'Admin';

        return [
            'greeting' => $greeting,
            'userName' => $userName,
            'dateLabel' => now('Europe/London')->format('l, j F Y'),
            'toDispatch' => Order::query()->whereIn('status', [OrderStatus::Paid->value, OrderStatus::Processing->value])->count(),
            'pendingReviews' => Review::query()->where('status', ReviewStatus::Pending->value)->count(),
            'openReturns' => OrderReturn::query()->whereIn('status', [ReturnStatus::Requested->value, ReturnStatus::Approved->value])->count(),
            'lowStock' => Product::query()->where('track_inventory', true)->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count(),
        ];
    }
}
