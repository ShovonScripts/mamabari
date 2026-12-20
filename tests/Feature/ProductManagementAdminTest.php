<?php

declare(strict_types=1);

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

it('renders the enhanced Products and Categories admin pages for super admin', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('super_admin');

    $category = Category::factory()->create(['name' => 'Handwoven Sarees']);
    Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Festive Jamdani Offer',
        'base_price_pence' => 11900,
        'compare_at_price_pence' => 14900,
        'is_featured' => true,
        'status' => ProductStatus::Active,
        'track_inventory' => true,
        'stock_quantity' => 3,
        'low_stock_threshold' => 5,
    ]);

    $this->actingAs($admin)
        ->get('/admin/products')
        ->assertOk()
        ->assertSee('Festive Jamdani Offer')
        ->assertSee('On Offer')
        ->assertSee('Low Stock')
        ->assertSee('Featured');

    $this->actingAs($admin)
        ->get('/admin/categories')
        ->assertOk()
        ->assertSee('Handwoven Sarees');
});
