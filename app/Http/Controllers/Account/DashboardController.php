<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\GdprService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Account/Dashboard', [
            'addressesCount' => $user?->addresses()->count() ?? 0,
            'wishlistCount' => $user?->wishlists()->count() ?? 0,
            'profile' => $user ? [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?? '',
                'marketing_opt_in' => (bool) $user->marketing_opt_in,
            ] : null,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:32'],
            'marketing_opt_in' => ['boolean'],
        ]);

        $optIn = (bool) ($validated['marketing_opt_in'] ?? false);

        $user->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'marketing_opt_in' => $optIn,
            'marketing_opt_in_at' => $optIn ? ($user->marketing_opt_in_at ?? now()) : null,
        ]);

        return back()->with('success', 'Your profile details have been updated.');
    }

    public function exportData(Request $request, GdprService $gdpr): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        return response()
            ->json($gdpr->exportUserData($user))
            ->header('Content-Disposition', 'attachment; filename="mamabari-my-data.json"');
    }
}
