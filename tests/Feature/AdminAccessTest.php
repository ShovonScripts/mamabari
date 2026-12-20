<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Role;

it('seeds all expected roles', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    foreach (UserRole::cases() as $role) {
        expect(Role::query()->where('name', $role->value)->exists())->toBeTrue();
    }
});

it('redirects guests from admin dashboard to admin login', function (): void {
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/admin/login')->assertOk();
});

it('forbids customers from accessing the admin panel', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $customer = User::factory()->create(['is_active' => true]);
    $customer->assignRole(UserRole::Customer->value);

    $this->actingAs($customer)
        ->get('/admin')
        ->assertForbidden();
});

it('allows active staff users to access the admin panel', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(UserRole::SuperAdmin->value);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk();
});
