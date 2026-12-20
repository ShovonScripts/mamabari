<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'string', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'marketing_opt_in' => ['boolean'],
        ]);

        $cartToken = $request->session()->get('cart_token');

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'marketing_opt_in' => (bool) ($validated['marketing_opt_in'] ?? false),
            'marketing_opt_in_at' => ! empty($validated['marketing_opt_in']) ? now() : null,
            'is_active' => true,
        ]);

        $user->assignRole(UserRole::Customer->value);

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        if (is_string($cartToken) && $cartToken !== '') {
            $this->cartService->mergeGuestCart($cartToken, $user);
            $request->session()->forget('cart_token');
        }

        return redirect('/account')->with('success', 'Your account has been created.');
    }
}
