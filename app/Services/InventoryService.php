<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InventoryMovementReason;
use App\Exceptions\InsufficientStockException;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * Atomically adjust stock for a product or variant and log an InventoryMovement.
     *
     * @throws InsufficientStockException
     */
    public function adjust(
        Product $product,
        ?ProductVariant $variant,
        int $quantityChange,
        InventoryMovementReason $reason,
        ?Model $reference = null,
        ?string $note = null,
        ?User $user = null,
    ): InventoryMovement {
        return DB::transaction(function () use ($product, $variant, $quantityChange, $reason, $reference, $note, $user): InventoryMovement {
            if ($variant !== null) {
                $lockedVariant = ProductVariant::query()->whereKey($variant->id)->lockForUpdate()->firstOrFail();

                if ($product->track_inventory && $quantityChange < 0 && ($lockedVariant->stock_quantity + $quantityChange) < 0) {
                    throw new InsufficientStockException("Insufficient stock for {$product->name} ({$lockedVariant->sku}).");
                }

                if ($product->track_inventory) {
                    $lockedVariant->increment('stock_quantity', $quantityChange);
                }
            } else {
                $lockedProduct = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();

                if ($lockedProduct->track_inventory && $quantityChange < 0 && ($lockedProduct->stock_quantity + $quantityChange) < 0) {
                    throw new InsufficientStockException("Insufficient stock for {$lockedProduct->name}.");
                }

                if ($lockedProduct->track_inventory) {
                    $lockedProduct->increment('stock_quantity', $quantityChange);
                }
            }

            return InventoryMovement::query()->create([
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'quantity_change' => $quantityChange,
                'reason' => $reason,
                'reference_type' => $reference !== null ? $reference::class : null,
                'reference_id' => $reference?->getKey(),
                'note' => $note,
                'user_id' => $user?->id,
            ]);
        });
    }

    /**
     * Reserve (decrement) stock for every line item in an order.
     * For food products with active batches, allocates FEFO (First Expired, First Out) automatically.
     *
     * @throws InsufficientStockException
     */
    public function reserveForOrder(Order $order): void
    {
        $order->loadMissing(['items.product', 'items.variant']);
        $foodCompliance = app(FoodComplianceService::class);

        DB::transaction(function () use ($order, $foodCompliance): void {
            foreach ($order->items as $item) {
                if ($item->product === null) {
                    continue;
                }

                $batchNote = null;
                if ($item->product->is_food_product && $item->product->batches()->exists()) {
                    $allocations = $foodCompliance->allocateFefo($item->product, $item->quantity, $item->variant_id);
                    $batchSummary = collect($allocations)
                        ->map(fn (array $a): string => "{$a['batch_number']}×{$a['allocated']}")
                        ->implode(', ');
                    $batchNote = " (FEFO: {$batchSummary})";
                }

                $this->adjust(
                    product: $item->product,
                    variant: $item->variant,
                    quantityChange: -$item->quantity,
                    reason: InventoryMovementReason::Sale,
                    reference: $order,
                    note: "Reserved for order {$order->number}".($batchNote ?? ''),
                );
            }
        });
    }

    /**
     * Release (restock) reserved inventory when an order is cancelled or expires.
     */
    public function releaseForOrder(Order $order, ?User $user = null): void
    {
        $order->loadMissing(['items.product', 'items.variant']);

        DB::transaction(function () use ($order, $user): void {
            foreach ($order->items as $item) {
                if ($item->product === null) {
                    continue;
                }

                $this->adjust(
                    product: $item->product,
                    variant: $item->variant,
                    quantityChange: $item->quantity,
                    reason: InventoryMovementReason::ReservationRelease,
                    reference: $order,
                    note: "Released from cancelled order {$order->number}",
                    user: $user,
                );
            }
        });
    }
}
