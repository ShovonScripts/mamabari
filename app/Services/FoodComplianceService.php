<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\ProductBatch;
use Illuminate\Support\Facades\DB;

class FoodComplianceService
{
    /**
     * Allocate stock from active, unexpired batches using FEFO (First Expired, First Out).
     * Never allocates from expired (use_by_date or best_before_date < today) or quarantined batches.
     *
     * @return list<array{batch_id: int, batch_number: string, allocated: int}>
     *
     * @throws InsufficientStockException
     */
    public function allocateFefo(Product $product, int $quantity, ?int $variantId = null): array
    {
        if ($quantity <= 0) {
            return [];
        }

        return DB::transaction(function () use ($product, $quantity, $variantId): array {
            $query = ProductBatch::query()
                ->where('product_id', $product->id)
                ->sellableFefo()
                ->lockForUpdate();

            if ($variantId !== null) {
                $query->where('variant_id', $variantId);
            }

            $batches = $query->get();
            $totalAvailable = (int) $batches->sum('quantity');

            if ($totalAvailable < $quantity) {
                throw new InsufficientStockException(
                    "Insufficient unexpired batch stock for {$product->name} (requested {$quantity}, available {$totalAvailable}).",
                );
            }

            $remaining = $quantity;
            $allocations = [];

            foreach ($batches as $batch) {
                if ($remaining <= 0) {
                    break;
                }

                $take = min($remaining, $batch->quantity);
                $newQty = $batch->quantity - $take;

                $batch->update([
                    'quantity' => $newQty,
                    'status' => $newQty === 0 ? 'depleted' : $batch->status,
                ]);

                $allocations[] = [
                    'batch_id' => $batch->id,
                    'batch_number' => $batch->batch_number,
                    'allocated' => $take,
                ];

                $remaining -= $take;
            }

            return $allocations;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function report(int $nearExpiryDays = 30): array
    {
        $foodProducts = Product::query()
            ->where('is_food_product', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'ingredients', 'allergens', 'country_of_origin']);

        $missingIngredients = [];
        $missingAllergens = [];
        $missingOrigin = [];

        foreach ($foodProducts as $p) {
            if (blank($p->ingredients)) {
                $missingIngredients[] = $p;
            }
            $allergens = is_array($p->allergens) ? $p->allergens : [];
            $hasAnyDeclaration = ! empty($allergens['contains'])
                || ! empty($allergens['may_contain'])
                || ! empty($allergens['free']);
            if (! $hasAnyDeclaration) {
                $missingAllergens[] = $p;
            }
            if (blank($p->country_of_origin)) {
                $missingOrigin[] = $p;
            }
        }

        $today = today()->toDateString();
        $nearCutoff = today()->addDays($nearExpiryDays)->toDateString();

        $expiredBatches = ProductBatch::query()
            ->with('product:id,name')
            ->where('quantity', '>', 0)
            ->where(fn ($q) => $q->whereDate('use_by_date', '<', $today)->orWhereDate('best_before_date', '<', $today))
            ->orderByRaw('COALESCE(use_by_date, best_before_date) ASC')
            ->get();

        $nearExpiryBatches = ProductBatch::query()
            ->with('product:id,name')
            ->where('status', 'active')
            ->where('quantity', '>', 0)
            ->where(fn ($q) => $q->whereNull('use_by_date')->orWhereDate('use_by_date', '>=', $today))
            ->where(fn ($q) => $q->whereNull('best_before_date')->orWhereDate('best_before_date', '>=', $today))
            ->where(fn ($q) => $q->whereDate('use_by_date', '<=', $nearCutoff)->orWhereDate('best_before_date', '<=', $nearCutoff))
            ->orderByRaw('COALESCE(use_by_date, best_before_date) ASC')
            ->get();

        return [
            'food_products_count' => $foodProducts->count(),
            'missing_ingredients' => $missingIngredients,
            'missing_allergens' => $missingAllergens,
            'missing_origin' => $missingOrigin,
            'expired_batches' => $expiredBatches,
            'near_expiry_batches' => $nearExpiryBatches,
        ];
    }
}
