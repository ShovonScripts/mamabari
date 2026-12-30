<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseOrders\Pages;

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use App\Services\PurchaseOrderService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use RuntimeException;

class EditPurchaseOrder extends EditRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('submit')
                ->label('Submit PO')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('info')
                ->visible(fn (): bool => $this->record instanceof PurchaseOrder && $this->record->status === 'draft')
                ->requiresConfirmation()
                ->action(function (): void {
                    /** @var PurchaseOrder $po */
                    $po = $this->record;
                    try {
                        app(PurchaseOrderService::class)->submit($po);
                        Notification::make()->title("PO {$po->number} submitted")->success()->send();
                        $this->refreshFormData(['status']);
                    } catch (RuntimeException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),
            DeleteAction::make()
                ->visible(fn (): bool => $this->record instanceof PurchaseOrder && $this->record->status === 'draft'),
        ];
    }
}
