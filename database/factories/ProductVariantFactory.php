<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => strtoupper(fake()->unique()->bothify('MBV-####-??')),
            'price_pence' => null,
            'compare_at_price_pence' => null,
            'stock_quantity' => fake()->numberBetween(2, 25),
            'weight_grams' => null,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
