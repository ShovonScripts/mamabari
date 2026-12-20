<?php

declare(strict_types=1);

use App\Enums\ProductType;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Product;
use App\Services\VariantGeneratorService;

it('generates cartesian variants and skips existing combinations', function (): void {
    $product = Product::factory()->create(['sku' => 'PANJABI']);

    $size = Attribute::factory()->create(['name' => 'Size', 'is_variant_defining' => true]);
    $m = AttributeValue::factory()->create(['attribute_id' => $size->id, 'value' => 'M']);
    $l = AttributeValue::factory()->create(['attribute_id' => $size->id, 'value' => 'L']);

    $colour = Attribute::factory()->create(['name' => 'Colour', 'is_variant_defining' => true]);
    $ivory = AttributeValue::factory()->create(['attribute_id' => $colour->id, 'value' => 'Ivory']);
    $navy = AttributeValue::factory()->create(['attribute_id' => $colour->id, 'value' => 'Navy']);

    $service = app(VariantGeneratorService::class);
    $created = $service->generate($product, [[$m->id, $l->id], [$ivory->id, $navy->id]], 8);

    expect($created)->toBe(4)
        ->and($product->fresh()?->type)->toBe(ProductType::Variable)
        ->and($product->variants()->count())->toBe(4);

    // Re-running with same groups creates 0 duplicates
    $createdAgain = $service->generate($product, [[$m->id, $l->id], [$ivory->id, $navy->id]], 8);
    expect($createdAgain)->toBe(0);
});
