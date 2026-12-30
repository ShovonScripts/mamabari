<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Support\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentPaymentsWidget extends BaseWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Recent Payments')
            ->query(Payment::query()->with('order')->latest()->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('order.number')->label('Order')->placeholder('—'),
                TextColumn::make('provider_payment_id')->label('Transaction ID')->limit(24),
                TextColumn::make('amount_pence')
                    ->label('Amount')
                    ->formatStateUsing(fn (int $state): string => Money::ofPence($state)->format()),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (PaymentStatus $state): string => $state->label())
                    ->color(fn (PaymentStatus $state): string => match ($state) {
                        PaymentStatus::Succeeded => 'success',
                        PaymentStatus::Pending, PaymentStatus::RequiresAction => 'warning',
                        PaymentStatus::Failed => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->dateTime('d/m/Y H:i'),
            ]);
    }
}
