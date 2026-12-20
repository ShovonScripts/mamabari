<?php

declare(strict_types=1);

use App\Models\Combo;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the admin Combo Deals resource for super admin', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('super_admin');

    $this->actingAs($admin)
        ->get('/admin/combos')
        ->assertOk()
        ->assertSee('Combo Deals');
});

it('displays active combos on /combos with computed savings and adds all items to basket', function (): void {
    $p1 = Product::factory()->create(['name' => 'Jamdani Saree', 'base_price_pence' => 10000, 'stock_quantity' => 5]);
    $p2 = Product::factory()->create(['name' => 'Sylheti Tea', 'base_price_pence' => 2000, 'stock_quantity' => 10]);

    $combo = Combo::query()->create([
        'title' => 'Festive Heritage Gift Box',
        'description' => 'A saree paired with single-estate Sylheti tea.',
        'combo_price_pence' => 9900,
        'is_featured' => true,
        'is_active' => true,
    ]);

    $combo->items()->create(['product_id' => $p1->id, 'quantity' => 1]);
    $combo->items()->create(['product_id' => $p2->id, 'quantity' => 2]);

    $this->get('/combos')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Combos/Index')
            ->has('combos', 1)
            ->where('combos.0.regular_total_pence', 14000)
            ->where('combos.0.savings_pence', 4100)
            ->where('combos.0.savings_percent', 29)
        );

    $this->post("/combos/{$combo->slug}/add")
        ->assertRedirect('/basket');
});
