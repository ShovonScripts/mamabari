<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SizeGuide;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SizeGuide>
 */
class SizeGuideFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'UK Clothing Size Guide',
            'content' => '<p>Chest &amp; length measurements in centimetres and inches.</p>',
        ];
    }
}
