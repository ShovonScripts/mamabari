<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TaxClass;
use App\Models\TaxRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaxRate>
 */
class TaxRateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tax_class_id' => TaxClass::factory(),
            'country_code' => 'GB',
            'rate_bps' => 2000,
            'is_active' => true,
        ];
    }
}
