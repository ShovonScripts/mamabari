<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reports')
                ->label('Reports & VAT')
                ->icon(Heroicon::OutlinedChartBarSquare)
                ->color('gray')
                ->url('/admin/reports'),
            CreateAction::make()
                ->label('New Order')
                ->icon(Heroicon::OutlinedPlus),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All')
                ->badge(fn (): int => Order::query()->count()),

            'to_dispatch' => Tab::make('To Dispatch')
                ->badge(fn (): int => Order::query()
                    ->whereIn('status', [OrderStatus::Paid->value, OrderStatus::Processing->value])
                    ->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->whereIn('status', [OrderStatus::Paid->value, OrderStatus::Processing->value])),

            'pending' => Tab::make('Pending')
                ->badge(fn (): int => Order::query()
                    ->where('status', OrderStatus::Pending->value)
                    ->count())
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('status', OrderStatus::Pending->value)),

            'shipped' => Tab::make('Shipped')
                ->badge(fn (): int => Order::query()
                    ->where('status', OrderStatus::Shipped->value)
                    ->count())
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('status', OrderStatus::Shipped->value)),

            'delivered' => Tab::make('Delivered')
                ->badge(fn (): int => Order::query()
                    ->where('status', OrderStatus::Delivered->value)
                    ->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('status', OrderStatus::Delivered->value)),

            'closed' => Tab::make('Cancelled / Refunded')
                ->badge(fn (): int => Order::query()
                    ->whereIn('status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value])
                    ->count())
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->whereIn('status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value])),
        ];
    }
}
