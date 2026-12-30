<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InventoryMovementReason;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PurchaseOrderService
{
    public function __construct(
        private readonly InventoryService $inventory,
    ) {}

    public function submit(PurchaseOrder $po): void
    {
        if ($po->status !== 'draft') {
            throw new RuntimeException('Only draft purchase orders can be submitted.');
        }

        if ($po->items()->count() === 0) {
            throw new RuntimeException('Cannot submit a purchase order with no line items.');
        }

        $po->recalculateTotal();
        $po->update([
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
    }

    public function cancel(PurchaseOrder $po): void
    {
        if (in_array($po->status, ['received', 'cancelled'], true)) {
            throw new RuntimeException("Cannot cancel a purchase order with status {$po->status}.");
        }

        $po->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
        ]);
    }

    /**
     * Receive full or partial quantities for a purchase order atomically.
     * Prevents duplicate/over-receiving and creates food batch records when applicable.
     *
     * @param  array<int, array{quantity: int, batch_number?: ?string, best_before_date?: ?string, use_by_date?: ?string}>  $receipts  Keyed by PurchaseOrderItem ID
     */
    public function receiveItems(PurchaseOrder $po, array $receipts, ?User $actor = null): void
    {
        if (! in_array($po->status, ['submitted', 'partially_received'], true)) {
            throw new RuntimeException('Only submitted or partially received purchase orders can receive stock.');
        }

        DB::transaction(function () use ($po, $receipts, $actor): void {
            $lockedPo = PurchaseOrder::query()
                ->with(['items.product', 'items.variant'])
                ->whereKey($po->id)
                ->lockForUpdate()
                ->firstOrFail();

            $receivedAny = false;

            foreach ($receipts as $itemId => $data) {
                $qty = (int) $data['quantity'];
                if ($qty <= 0) {
                    continue;
                }

                /** @var ?PurchaseOrderItem $item */
                $item = $lockedPo->items->firstWhere('id', $itemId);
                if ($item === null) {
                    continue;
                }

                $remaining = $item->remainingQuantity();
                if ($qty > $remaining) {
                    throw new RuntimeException("Cannot receive {$qty} units for {$item->product->name} — only {$remaining} remaining.");
                }

                $batchNumber = filled($data['batch_number'] ?? null)
                    ? trim((string) $data['batch_number'])
                    : ($item->batch_number ?: "{$lockedPo->number}-{$item->id}");

                $item->update([
                    'received_quantity' => $item->received_quantity + $qty,
                    'batch_number' => $batchNumber,
                    'best_before_date' => $data['best_before_date'] ?? $item->best_before_date,
                    'use_by_date' => $data['use_by_date'] ?? $item->use_by_date,
                ]);

                // Update stock atomically and log InventoryMovement
                $this->inventory->adjust(
                    product: $item->product,
                    variant: $item->variant,
                    quantityChange: $qty,
                    reason: InventoryMovementReason::Restock,
                    reference: $lockedPo,
                    note: "PO {$lockedPo->number} received (Batch: {$batchNumber})",
                    user: $actor,
                );

                // Create/update batch tracking record for food products or when expiry/batch is provided
                if ($item->product->is_food_product || filled($data['best_before_date'] ?? null) || filled($data['use_by_date'] ?? null)) {
                    $batch = ProductBatch::query()->firstOrNew([
                        'product_id' => $item->product_id,
                        'batch_number' => $batchNumber,
                    ]);

                    $batch->variant_id = $item->variant_id;
                    $batch->warehouse_id = $lockedPo->warehouse_id;
                    $batch->best_before_date = $item->best_before_date;
                    $batch->use_by_date = $item->use_by_date;
                    $batch->quantity = ($batch->exists ? $batch->quantity : 0) + $qty;
                    $batch->status = 'active';
                    $batch->save();
                }

                $receivedAny = true;
            }

            if (! $receivedAny) {
                throw new RuntimeException('Please enter a positive received quantity for at least one line item.');
            }

            $allReceived = $lockedPo->fresh()->items->every(fn (PurchaseOrderItem $i): bool => $i->remainingQuantity() === 0);

            $lockedPo->update([
                'status' => $allReceived ? 'received' : 'partially_received',
                'received_at' => $allReceived ? now() : $lockedPo->received_at,
            ]);
        });
    }
}
