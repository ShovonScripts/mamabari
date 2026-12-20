<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentOrdersWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Recent Orders')
            ->query(Order::query()->latest('placed_at')->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('number')->label('Order'),
                TextColumn::make('email')->label('Customer'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label())
                    ->color(fn (OrderStatus $state): string => $state->color()),
                TextColumn::make('total_pence')
                    ->label('Total')
                    ->formatStateUsing(fn (int $state): string => Money::ofPence($state)->format()),
                TextColumn::make('placed_at')->dateTime('d/m/Y H:i'),
            ]);
    }
}
