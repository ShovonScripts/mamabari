<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\InvoiceService;
use App\Services\OrderService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use RuntimeException;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('placed_at', 'desc')
            ->columns([
                TextColumn::make('number')->searchable()->sortable()->copyable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label())
                    ->color(fn (OrderStatus $state): string => $state->color()),
                TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge()
                    ->formatStateUsing(fn (PaymentStatus $state): string => $state->label()),
                TextColumn::make('total_pence')
                    ->label('Total')
                    ->formatStateUsing(fn (int $state): string => Money::ofPence($state)->format())
                    ->sortable(),
                TextColumn::make('placed_at')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $s) => [$s->value => $s->label()])),
                SelectFilter::make('payment_status')
                    ->label('Payment status')
                    ->options(collect(PaymentStatus::cases())->mapWithKeys(fn (PaymentStatus $s) => [$s->value => $s->label()])),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('dispatch')
                    ->label('Dispatch')
                    ->visible(fn (Order $record): bool => in_array($record->status, [OrderStatus::Paid, OrderStatus::Processing], true))
                    ->schema([
                        TextInput::make('carrier')->required()->default('Royal Mail Tracked 48'),
                        TextInput::make('tracking_number')->label('Tracking number'),
                        TextInput::make('tracking_url')->label('Tracking URL')->url(),
                    ])
                    ->action(function (Order $record, array $data, OrderService $orders): void {
                        $orders->createShipment(
                            order: $record,
                            carrier: (string) $data['carrier'],
                            trackingNumber: isset($data['tracking_number']) ? (string) $data['tracking_number'] : null,
                            trackingUrl: isset($data['tracking_url']) ? (string) $data['tracking_url'] : null,
                            actor: auth()->user(),
                        );

                        Notification::make()->title("Order {$record->number} marked as dispatched.")->success()->send();
                    }),
                Action::make('refund')
                    ->label('Refund')
                    ->color('danger')
                    ->visible(fn (Order $record): bool => in_array($record->payment_status, [PaymentStatus::Succeeded, PaymentStatus::PartiallyRefunded], true))
                    ->schema([
                        TextInput::make('amount_pence')
                            ->label('Amount to refund (pence)')
                            ->numeric()
                            ->required()
                            ->default(fn (Order $record): int => $record->total_pence),
                        TextInput::make('reason')->label('Reason')->maxLength(255),
                        Toggle::make('restock')->label('Restock items')->default(false),
                    ])
                    ->action(function (Order $record, array $data, OrderService $orders): void {
                        try {
                            $orders->issueRefund(
                                order: $record,
                                amountPence: (int) $data['amount_pence'],
                                reason: isset($data['reason']) ? (string) $data['reason'] : null,
                                actor: auth()->user(),
                                restock: (bool) ($data['restock'] ?? false),
                            );
                            Notification::make()->title('Refund issued successfully.')->success()->send();
                        } catch (RuntimeException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('invoice')
                    ->label('Invoice PDF')
                    ->action(function (Order $record, InvoiceService $invoices) {
                        $pdf = $invoices->renderPdf($record);

                        return response()->streamDownload(
                            static fn () => print ($pdf->output()),
                            "invoice-{$record->number}.pdf",
                            ['Content-Type' => 'application/pdf'],
                        );
                    }),
            ]);
    }
}
