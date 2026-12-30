<?php

declare(strict_types=1);

namespace App\Filament\Resources\OrderReturns\Tables;

use App\Enums\PaymentStatus;
use App\Enums\ReturnStatus;
use App\Enums\UserRole;
use App\Models\OrderReturn;
use App\Services\ReturnService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;

class OrderReturnsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['order', 'user']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order.number')
                    ->label('Order')
                    ->searchable()
                    ->url(fn (OrderReturn $record): ?string => $record->order_id ? "/admin/orders/{$record->order_id}/edit" : null),
                TextColumn::make('order.email')
                    ->label('Customer')
                    ->searchable()
                    ->limit(28),
                TextColumn::make('reason')->limit(35),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (ReturnStatus $state): string => $state->label())
                    ->color(fn (ReturnStatus $state): string => match ($state) {
                        ReturnStatus::Approved, ReturnStatus::Refunded => 'success',
                        ReturnStatus::Requested, ReturnStatus::Received => 'warning',
                        ReturnStatus::Rejected => 'danger',
                        ReturnStatus::Closed => 'gray',
                    }),
                TextColumn::make('created_at')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(ReturnStatus::cases())->mapWithKeys(fn (ReturnStatus $s) => [$s->value => $s->label()])),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('approve')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (OrderReturn $record): bool => $record->status === ReturnStatus::Requested)
                    ->schema([Textarea::make('admin_note')->label('Return instructions')])
                    ->action(function (OrderReturn $record, array $data, ReturnService $returns): void {
                        $returns->updateStatus($record, ReturnStatus::Approved, filled($data['admin_note'] ?? null) ? (string) $data['admin_note'] : null);
                        Notification::make()->title('Return approved and customer notified.')->success()->send();
                    }),
                Action::make('reject')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (OrderReturn $record): bool => $record->status === ReturnStatus::Requested)
                    ->schema([Textarea::make('admin_note')->label('Reason for rejection')->required()])
                    ->action(function (OrderReturn $record, array $data, ReturnService $returns): void {
                        $returns->updateStatus($record, ReturnStatus::Rejected, (string) $data['admin_note']);
                        Notification::make()->title('Return rejected and customer notified.')->success()->send();
                    }),
                Action::make('markReceived')
                    ->label('Mark received')
                    ->icon(Heroicon::OutlinedInboxArrowDown)
                    ->visible(fn (OrderReturn $record): bool => $record->status === ReturnStatus::Approved)
                    ->schema([Textarea::make('admin_note')->label('Inspection notes (condition of items)')])
                    ->action(function (OrderReturn $record, array $data, ReturnService $returns): void {
                        $returns->updateStatus($record, ReturnStatus::Received, filled($data['admin_note'] ?? null) ? (string) $data['admin_note'] : null);
                        Notification::make()->title('Return marked as received.')->success()->send();
                    }),
                Action::make('issueRefund')
                    ->label('Issue Refund')
                    ->icon(Heroicon::OutlinedReceiptRefund)
                    ->color('danger')
                    ->visible(function (OrderReturn $record): bool {
                        $canRefund = auth()->user()?->hasRole(UserRole::SuperAdmin->value) || (auth()->user()?->can('refund_orders') ?? false);
                        $eligibleStatus = in_array($record->status, [ReturnStatus::Approved, ReturnStatus::Received], true);
                        $paid = $record->order !== null && in_array($record->order->payment_status, [PaymentStatus::Succeeded, PaymentStatus::PartiallyRefunded], true);

                        return $canRefund && $eligibleStatus && $paid;
                    })
                    ->schema(function (OrderReturn $record): array {
                        $alreadyRefunded = (int) $record->order->refunds()->sum('amount_pence');
                        $refundable = max(0, $record->order->total_pence - $alreadyRefunded);

                        return [
                            TextInput::make('amount_gbp')
                                ->label('Refund Amount (£)')
                                ->prefix('£')
                                ->numeric()
                                ->step('0.01')
                                ->required()
                                ->minValue(0.01)
                                ->default(number_format($refundable / 100, 2, '.', ''))
                                ->helperText('Maximum refundable: £'.number_format($refundable / 100, 2)),
                            Toggle::make('restock')
                                ->label('Restock returned items (keep OFF for food/perishables or damaged goods)')
                                ->default(false),
                        ];
                    })
                    ->action(function (OrderReturn $record, array $data, ReturnService $returns): void {
                        try {
                            $amountPence = (int) round(((float) $data['amount_gbp']) * 100);
                            $returns->refundReturn(
                                return: $record,
                                amountPence: $amountPence,
                                actor: auth()->user(),
                                restock: (bool) ($data['restock'] ?? false),
                            );
                            Notification::make()->title('Return refunded and customer notified.')->success()->send();
                        } catch (RuntimeException $e) {
                            Notification::make()->title('Refund failed')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }
}
