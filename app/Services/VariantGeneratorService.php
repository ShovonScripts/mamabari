<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProductType;
use App\Models\AttributeValue;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VariantGeneratorService
{
    /**
     * Generate Cartesian product variants for a variable product from grouped AttributeValue IDs.
     *
     * @param  array<int, list<int>>  $attributeValueGroups  Map of attribute_id => list of attribute_value_ids
     * @return int Number of newly created variants
     */
    public function generate(Product $product, array $attributeValueGroups, int $defaultStock = 10): int
    {
        $filteredGroups = array_values(array_filter($attributeValueGroups, static fn (array $ids): bool => $ids !== []));

        if ($filteredGroups === []) {
            return 0;
        }

        $combinations = $this->cartesian($filteredGroups);

        return DB::transaction(function () use ($product, $combinations, $defaultStock): int {
            if ($product->type !== ProductType::Variable) {
                $product->update(['type' => ProductType::Variable]);
            }

            $existingSets = $product->variants()
                ->with('attributeValues:id')
                ->get()
                ->map(function (ProductVariant $variant): string {
                    $ids = $variant->attributeValues->pluck('id')->sort()->values()->all();

                    return implode('-', $ids);
                })
                ->all();

            $existingLookup = array_flip($existingSets);
            $created = 0;
            $baseSku = $product->sku ?: Str::upper(Str::slug($product->name, ''));
            $baseSku = Str::limit($baseSku, 12, '');
            $sortOrder = (int) $product->variants()->max('sort_order');

            /** @var array<int, AttributeValue> $valueModels */
            $valueModels = AttributeValue::query()
                ->whereIn('id', array_merge(...$combinations))
                ->get()
                ->keyBy('id')
                ->all();

            foreach ($combinations as $combo) {
                $sorted = $combo;
                sort($sorted);
                $signature = implode('-', $sorted);

                if (isset($existingLookup[$signature])) {
                    continue;
                }

                $skuSuffix = collect($combo)
                    ->map(static fn (int $id): string => Str::upper(Str::limit($valueModels[$id]->slug ?? (string) $id, 4, '')))
                    ->implode('-');

                $sku = $this->uniqueSku("{$baseSku}-{$skuSuffix}");

                $variant = $product->variants()->create([
                    'sku' => $sku,
                    'price_pence' => null,
                    'stock_quantity' => $defaultStock,
                    'is_active' => true,
                    'sort_order' => ++$sortOrder,
                ]);

                $variant->attributeValues()->sync($combo);
                $created++;
            }

            return $created;
        });
    }

    /**
     * @param  list<list<int>>  $arrays
     * @return list<list<int>>
     */
    private function cartesian(array $arrays): array
    {
        $result = [[]];

        foreach ($arrays as $propertyValues) {
            $tmp = [];

            foreach ($result as $resultItem) {
                foreach ($propertyValues as $propertyValue) {
                    $tmp[] = [...$resultItem, $propertyValue];
                }
            }

            $result = $tmp;
        }

        return $result;
    }

    private function uniqueSku(string $candidate): string
    {
        $sku = $candidate;
        $counter = 1;

        while (ProductVariant::withTrashed()->where('sku', $sku)->exists()) {
            $sku = "{$candidate}-{$counter}";
            $counter++;
        }

        return $sku;
    }
}
