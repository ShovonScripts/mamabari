<?php

declare(strict_types=1);

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Inertia\Testing\AssertableInertia as Assert;

it('renders shop listing with only active products', function (): void {
    $active = Product::factory()->create(['name' => 'Active Jamdani', 'status' => ProductStatus::Active]);
    Product::factory()->create(['name' => 'Draft Saree', 'status' => ProductStatus::Draft]);

    $this->get('/shop')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Shop/Index')
            ->has('products.data', 1)
            ->where('products.data.0.slug', $active->slug));
});

it('filters products by category including subcategories', function (): void {
    $parent = Category::factory()->create(['name' => 'Clothing']);
    $child = Category::factory()->create(['name' => 'Sarees', 'parent_id' => $parent->id]);
    $other = Category::factory()->create(['name' => 'Books']);

    $saree = Product::factory()->create(['category_id' => $child->id, 'status' => ProductStatus::Active]);
    Product::factory()->create(['category_id' => $other->id, 'status' => ProductStatus::Active]);

    $this->get("/category/{$parent->slug}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $saree->id));
});

it('filters by price range, sale, stock, and attribute', function (): void {
    $colour = Attribute::factory()->create(['name' => 'Colour', 'is_filterable' => true]);
    $emerald = AttributeValue::factory()->create(['attribute_id' => $colour->id, 'value' => 'Emerald']);

    $match = Product::factory()->create([
        'base_price_pence' => 5000,
        'compare_at_price_pence' => 6500,
        'stock_quantity' => 5,
        'status' => ProductStatus::Active,
    ]);
    $match->attributes()->attach($colour->id, ['attribute_value_id' => $emerald->id]);

    Product::factory()->create([
        'base_price_pence' => 15000,
        'compare_at_price_pence' => null,
        'stock_quantity' => 0,
        'status' => ProductStatus::Active,
    ]);

    $this->get("/shop?in_stock=1&on_sale=1&min_price=40&max_price=60&attr[{$colour->slug}]={$emerald->slug}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $match->id));
});

it('renders product detail page with variants and hides drafts', function (): void {
    $product = Product::factory()->create([
        'type' => ProductType::Variable,
        'status' => ProductStatus::Active,
    ]);

    $size = Attribute::factory()->create(['name' => 'Size', 'is_variant_defining' => true]);
    $m = AttributeValue::factory()->create(['attribute_id' => $size->id, 'value' => 'M']);

    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price_pence' => 4900]);
    $variant->attributeValues()->attach($m->id);

    $this->get("/product/{$product->slug}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Product/Show')
            ->where('product.id', $product->id)
            ->has('product.variants', 1));

    $draft = Product::factory()->create(['status' => ProductStatus::Draft]);
    $this->get("/product/{$draft->slug}")->assertNotFound();
});

it('searches products and returns live suggestions', function (): void {
    $product = Product::factory()->create([
        'name' => 'Dhakai Jamdani Saree Emerald',
        'status' => ProductStatus::Active,
    ]);

    $this->get('/search?q=Jamdani')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id));

    $this->getJson('/api/v1/search/suggestions?q=Jamdani')
        ->assertOk()
        ->assertJsonPath('data.products.0.id', $product->id);
});
