<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TaxClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaxClass>
 */
class TaxClassFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Standard 20%',
        ];
    }
}
