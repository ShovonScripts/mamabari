<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\InvoiceService;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use RuntimeException;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('changeStatus')
                ->label('Change Status')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('primary')
                ->visible(function (): bool {
                    /** @var Order $record */
                    $record = $this->getRecord();

                    return $record->status->allowedTransitions() !== [];
                })
                ->schema(function (): array {
                    /** @var Order $record */
                    $record = $this->getRecord();
                    $options = collect($record->status->allowedTransitions())
                        ->mapWithKeys(fn (OrderStatus $s): array => [$s->value => $s->label()])
                        ->all();

                    return [
                        Select::make('new_status')
                            ->label('New Status')
                            ->options($options)
                            ->required(),
                        Textarea::make('note')
                            ->label('Status Note (Optional)')
                            ->rows(2)
                            ->maxLength(500),
                    ];
                })
                ->action(function (array $data, OrderService $orders): void {
                    /** @var Order $record */
                    $record = $this->getRecord();
                    $newStatus = OrderStatus::from((string) $data['new_status']);

                    try {
                        $orders->transitionStatus(
                            order: $record,
                            newStatus: $newStatus,
                            actor: auth()->user(),
                            note: filled($data['note'] ?? null) ? (string) $data['note'] : null,
                        );
                        $this->refreshFormData(['status', 'payment_status']);
                        Notification::make()->title("Order updated to {$newStatus->label()}.")->success()->send();
                    } catch (RuntimeException $e) {
                        Notification::make()->title('Invalid status transition')->body($e->getMessage())->danger()->send();
                    }
                }),
            Action::make('dispatch')
                ->label('Dispatch Order')
                ->icon(Heroicon::OutlinedTruck)
                ->color('success')
                ->visible(function (): bool {
                    /** @var Order $record */
                    $record = $this->getRecord();

                    return in_array($record->status, [
                        OrderStatus::Paid,
                        OrderStatus::Confirmed,
                        OrderStatus::Processing,
                        OrderStatus::Packed,
                    ], true);
                })
                ->schema([
                    TextInput::make('carrier')->required()->default('Royal Mail Tracked 48'),
                    TextInput::make('tracking_number')->label('Tracking number'),
                    TextInput::make('tracking_url')->label('Tracking URL')->url(),
                ])
                ->action(function (array $data, OrderService $orders): void {
                    /** @var Order $record */
                    $record = $this->getRecord();
                    $orders->createShipment(
                        order: $record,
                        carrier: (string) $data['carrier'],
                        trackingNumber: filled($data['tracking_number'] ?? null) ? (string) $data['tracking_number'] : null,
                        trackingUrl: filled($data['tracking_url'] ?? null) ? (string) $data['tracking_url'] : null,
                        actor: auth()->user(),
                    );
                    $this->refreshFormData(['status']);
                    Notification::make()->title("Order {$record->number} marked as dispatched.")->success()->send();
                }),
            Action::make('invoice')
                ->label('Invoice PDF')
                ->icon(Heroicon::OutlinedDocumentText)
                ->color('gray')
                ->action(function (InvoiceService $invoices) {
                    /** @var Order $record */
                    $record = $this->getRecord();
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
                ->visible(function (): bool {
                    /** @var Order $record */
                    $record = $this->getRecord();
                    $canRefund = auth()->user()?->hasRole(UserRole::SuperAdmin->value) || (auth()->user()?->can('refund_orders') ?? false);

                    return $canRefund && in_array($record->payment_status, [PaymentStatus::Succeeded, PaymentStatus::PartiallyRefunded], true);
                })
                ->schema(function (): array {
                    /** @var Order $record */
                    $record = $this->getRecord();

                    return [
                        TextInput::make('amount_gbp')
                            ->label('Amount to refund (£)')
                            ->prefix('£')
                            ->numeric()
                            ->step('0.01')
                            ->required()
                            ->minValue(0.01)
                            ->default(number_format($record->total_pence / 100, 2, '.', '')),
                        TextInput::make('reason')->label('Reason')->maxLength(255),
                        Toggle::make('restock')->label('Restock items')->default(false),
                    ];
                })
                ->action(function (array $data, OrderService $orders): void {
                    /** @var Order $record */
                    $record = $this->getRecord();

                    try {
                        $amountPence = (int) round(((float) $data['amount_gbp']) * 100);
                        $orders->issueRefund(
                            order: $record,
                            amountPence: $amountPence,
                            reason: filled($data['reason'] ?? null) ? (string) $data['reason'] : null,
                            actor: auth()->user(),
                            restock: (bool) ($data['restock'] ?? false),
                        );
                        $this->refreshFormData(['status', 'payment_status']);
                        Notification::make()->title('Refund issued successfully.')->success()->send();
                    } catch (RuntimeException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
