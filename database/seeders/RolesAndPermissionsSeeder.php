<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'manage_products',
            'manage_categories',
            'manage_orders',
            'refund_orders',
            'manage_customers',
            'manage_coupons',
            'manage_shipping',
            'manage_content',
            'manage_settings',
            'view_reports',
            'manage_users',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $rolePermissions = [
            UserRole::SuperAdmin->value => $permissions,
            UserRole::Admin->value => [
                'manage_products',
                'manage_categories',
                'manage_orders',
                'refund_orders',
                'manage_customers',
                'manage_coupons',
                'manage_shipping',
                'manage_content',
                'manage_settings',
                'view_reports',
            ],
            UserRole::Manager->value => [
                'manage_products',
                'manage_categories',
                'manage_orders',
                'manage_coupons',
                'manage_content',
                'view_reports',
            ],
            UserRole::Support->value => [
                'manage_orders',
                'manage_customers',
            ],
            UserRole::Customer->value => [],
        ];

        foreach ($rolePermissions as $roleName => $assignedPermissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($assignedPermissions);
        }

        $adminEmail = config('mamabari.admin_email');
        $adminPassword = config('mamabari.admin_password');

        if (is_string($adminEmail) && $adminEmail !== '' && is_string($adminPassword) && $adminPassword !== '') {
            $admin = User::query()->updateOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => 'Mamabari Super Admin',
                    'password' => Hash::make($adminPassword),
                    'email_verified_at' => now(),
                    'is_active' => true,
                ],
            );

            $admin->syncRoles([UserRole::SuperAdmin->value]);
        }
    }
}
