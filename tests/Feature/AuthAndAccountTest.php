<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\Address;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

it('registers a customer, logs in, and enforces login throttling', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->post('/register', [
        'name' => 'Amina Rahman',
        'email' => 'amina@example.co.uk',
        'password' => 'SecretPass123!',
        'password_confirmation' => 'SecretPass123!',
    ])->assertRedirect('/account');

    $user = User::query()->where('email', 'amina@example.co.uk')->firstOrFail();
    expect($user->hasRole(UserRole::Customer->value))->toBeTrue();

    $this->post('/logout')->assertRedirect('/');

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => 'amina@example.co.uk',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    $this->post('/login', [
        'email' => 'amina@example.co.uk',
        'password' => 'SecretPass123!',
    ])->assertSessionHasErrors('email');
});

it('prevents IDOR on customer addresses and validates UK postcodes', function (): void {
    $alice = User::factory()->create();
    $bob = User::factory()->create();

    $this->actingAs($alice)
        ->post('/account/addresses', [
            'type' => 'shipping',
            'full_name' => 'Alice Begum',
            'line_1' => '14 Brick Lane',
            'city' => 'London',
            'postcode' => 'e1 6rf',
            'is_default_shipping' => true,
        ])
        ->assertRedirect();

    $address = Address::query()->where('user_id', $alice->id)->firstOrFail();
    expect($address->postcode)->toBe('E1 6RF');

    // Bob cannot delete Alice's address
    $this->actingAs($bob)
        ->delete("/account/addresses/{$address->id}")
        ->assertForbidden();
});
