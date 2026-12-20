<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GdprService
{
    /**
     * Export all personal data held for a customer in UK GDPR-compliant structured format.
     *
     * @return array<string, mixed>
     */
    public function exportUserData(User $user): array
    {
        $user = $user->fresh() ?? $user;
        $user->loadMissing(['addresses', 'orders.items', 'wishlists.product:id,name,slug']);

        return [
            'exported_at' => now()->toIso8601String(),
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'marketing_opt_in' => $user->marketing_opt_in,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'addresses' => $user->addresses->map(fn ($addr): array => [
                'type' => $addr->type,
                'full_name' => $addr->full_name,
                'line_1' => $addr->line_1,
                'line_2' => $addr->line_2,
                'city' => $addr->city,
                'county' => $addr->county,
                'postcode' => $addr->postcode,
                'country_code' => $addr->country_code,
            ])->values()->all(),
            'orders' => $user->orders->map(fn ($order): array => [
                'number' => $order->number,
                'status' => $order->status->value,
                'total_pence' => $order->total_pence,
                'placed_at' => $order->placed_at?->toIso8601String(),
                'items' => $order->items->map(fn ($i): array => [
                    'name' => $i->name,
                    'quantity' => $i->quantity,
                    'total_pence' => $i->total_pence,
                ])->values()->all(),
            ])->values()->all(),
            'wishlist' => $user->wishlists->map(fn ($w): array => [
                'product' => $w->product->name,
                'slug' => $w->product->slug,
            ])->values()->all(),
        ];
    }

    /**
     * Anonymise a customer's personal data while preserving accounting order records (UK 6-year rule).
     */
    public function anonymiseUser(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $token = Str::random(10);
            $anonymisedEmail = "anonymised-{$user->id}-{$token}@deleted.mamabari.local";

            $user->addresses()->delete();
            $user->wishlists()->delete();
            $user->orders()->update(['email' => $anonymisedEmail]);

            $user->forceFill([
                'name' => 'Deleted Customer',
                'email' => $anonymisedEmail,
                'phone' => null,
                'marketing_opt_in' => false,
                'marketing_opt_in_at' => null,
                'is_active' => false,
                'remember_token' => null,
            ])->save();
        });
    }
}
