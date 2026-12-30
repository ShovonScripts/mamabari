<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Services\InvoiceService;
use App\Services\OrderService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['shippingAddress', 'shipments'])->withCount('items'))
            ->defaultSort('placed_at', 'desc')
            ->columns([
                TextColumn::make('number')
                    ->label('Order')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->description(fn (Order $record): string => $record->placed_at?->format('d/m/Y H:i') ?? '—'),
                TextColumn::make('email')
                    ->label('Customer')
                    ->searchable()
                    ->description(fn (Order $record): string => $record->shippingAddress !== null
                        ? "{$record->shippingAddress->full_name} · {$record->shippingAddress->postcode}"
                        : 'Guest checkout'),
                TextColumn::make('items_count')
                    ->label('Items')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label())
                    ->color(fn (OrderStatus $state): string => $state->color()),
                TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge()
                    ->formatStateUsing(fn (PaymentStatus $state): string => $state->label())
                    ->color(fn (PaymentStatus $state): string => match ($state) {
                        PaymentStatus::Succeeded => 'success',
                        PaymentStatus::Pending, PaymentStatus::RequiresAction => 'warning',
                        PaymentStatus::Failed => 'danger',
                        PaymentStatus::Cancelled, PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded => 'gray',
                    }),
                TextColumn::make('total_pence')
                    ->label('Total')
                    ->formatStateUsing(fn (int $state): string => Money::ofPence($state)->format())
                    ->description(fn (Order $record): ?string => $record->shipping_method_name)
                    ->sortable(),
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
                ActionGroup::make([
                    Action::make('dispatch')
                        ->label('Dispatch Order')
                        ->icon(Heroicon::OutlinedTruck)
                        ->color('primary')
                        ->visible(fn (Order $record): bool => in_array($record->status, [
                            OrderStatus::Paid,
                            OrderStatus::Confirmed,
                            OrderStatus::Processing,
                            OrderStatus::Packed,
                        ], true))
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
                    Action::make('markDelivered')
                        ->label('Mark as Delivered')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->requiresConfirmation()
                        ->visible(fn (Order $record): bool => $record->status === OrderStatus::Shipped)
                        ->action(function (Order $record, OrderService $orders): void {
                            try {
                                $orders->transitionStatus(
                                    order: $record,
                                    newStatus: OrderStatus::Delivered,
                                    actor: auth()->user(),
                                    note: 'Marked as delivered in admin panel.',
                                );

                                Notification::make()->title("Order {$record->number} marked as delivered.")->success()->send();
                            } catch (RuntimeException $e) {
                                Notification::make()->title($e->getMessage())->danger()->send();
                            }
                        }),
                    Action::make('invoice')
                        ->label('Download Invoice PDF')
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->color('gray')
                        ->action(function (Order $record, InvoiceService $invoices) {
                            $pdf = $invoices->renderPdf($record);

                            return response()->streamDownload(
                                static fn () => print ($pdf->output()),
                                "invoice-{$record->number}.pdf",
                                ['Content-Type' => 'application/pdf'],
                            );
                        }),
                    Action::make('refund')
                        ->label('Issue Refund')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('danger')
                        ->visible(fn (Order $record): bool => (auth()->user()?->hasRole(UserRole::SuperAdmin->value) || (auth()->user()?->can('refund_orders') ?? false))
                            && in_array($record->payment_status, [PaymentStatus::Succeeded, PaymentStatus::PartiallyRefunded], true))
                        ->schema([
                            TextInput::make('amount_gbp')
                                ->label('Amount to refund (£)')
                                ->prefix('£')
                                ->numeric()
                                ->required()
                                ->minValue(0.01)
                                ->default(fn (Order $record): string => number_format($record->total_pence / 100, 2, '.', '')),
                            TextInput::make('reason')->label('Reason')->maxLength(255),
                            Toggle::make('restock')->label('Restock items')->default(false),
                        ])
                        ->action(function (Order $record, array $data, OrderService $orders): void {
                            try {
                                $amountPence = (int) round(((float) $data['amount_gbp']) * 100);
                                $orders->issueRefund(
                                    order: $record,
                                    amountPence: $amountPence,
                                    reason: isset($data['reason']) ? (string) $data['reason'] : null,
                                    actor: auth()->user(),
                                    restock: (bool) ($data['restock'] ?? false),
                                );
                                Notification::make()->title('Refund issued successfully.')->success()->send();
                            } catch (RuntimeException $e) {
                                Notification::make()->title($e->getMessage())->danger()->send();
                            }
                        }),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('exportCsv')
                        ->label('Export CSV')
                        ->icon(Heroicon::OutlinedDocumentArrowDown)
                        ->action(function (Collection $records): StreamedResponse {
                            return response()->streamDownload(function () use ($records): void {
                                $out = fopen('php://output', 'w');
                                if ($out === false) {
                                    return;
                                }

                                fputcsv($out, ['Order Number', 'Date', 'Email', 'Customer', 'Postcode', 'Status', 'Payment', 'Total (GBP)']);
                                foreach ($records as $record) {
                                    if (! $record instanceof Order) {
                                        continue;
                                    }
                                    fputcsv($out, [
                                        $record->number,
                                        $record->placed_at?->format('Y-m-d H:i') ?? '',
                                        $record->email,
                                        $record->shippingAddress->full_name ?? '',
                                        $record->shippingAddress->postcode ?? '',
                                        $record->status->label(),
                                        $record->payment_status->label(),
                                        number_format($record->total_pence / 100, 2, '.', ''),
                                    ]);
                                }
                                fclose($out);
                            }, 'mamabari-orders.csv', ['Content-Type' => 'text/csv']);
                        }),
                ]),
            ]);
    }
}
