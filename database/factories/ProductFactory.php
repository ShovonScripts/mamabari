<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use App\Models\TaxClass;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $basePrice = fake()->numberBetween(1200, 14500);

        return [
            'vendor_id' => Vendor::factory(),
            'category_id' => Category::factory(),
            'tax_class_id' => TaxClass::factory(),
            'name' => fake()->unique()->words(3, true),
            'type' => ProductType::Simple,
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraphs(2, true),
            'brand' => 'Mamabari Craft',
            'base_price_pence' => $basePrice,
            'compare_at_price_pence' => null,
            'sku' => strtoupper(fake()->unique()->bothify('MB-####-??')),
            'track_inventory' => true,
            'stock_quantity' => fake()->numberBetween(5, 40),
            'low_stock_threshold' => 5,
            'weight_grams' => fake()->numberBetween(200, 1200),
            'status' => ProductStatus::Active,
            'is_featured' => false,
            'published_at' => now(),
        ];
    }
}
