<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Support\UkPostcode;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AddressController extends Controller
{
    public function index(Request $request): Response
    {
        $addresses = $request->user()?->addresses()->latest()->get() ?? collect();

        return Inertia::render('Account/Addresses', [
            'addresses' => $addresses,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $validated = $this->validateAddress($request);
        $validated['postcode'] = UkPostcode::normalise($validated['postcode']);

        if (! empty($validated['is_default_shipping'])) {
            $user->addresses()->update(['is_default_shipping' => false]);
        }

        if (! empty($validated['is_default_billing'])) {
            $user->addresses()->update(['is_default_billing' => false]);
        }

        $user->addresses()->create($validated);

        return back()->with('success', 'Address saved.');
    }

    public function update(Request $request, Address $address): RedirectResponse
    {
        $this->authorize('update', $address);

        $validated = $this->validateAddress($request);
        $validated['postcode'] = UkPostcode::normalise($validated['postcode']);

        if (! empty($validated['is_default_shipping'])) {
            $request->user()?->addresses()->whereKeyNot($address->id)->update(['is_default_shipping' => false]);
        }

        if (! empty($validated['is_default_billing'])) {
            $request->user()?->addresses()->whereKeyNot($address->id)->update(['is_default_billing' => false]);
        }

        $address->update($validated);

        return back()->with('success', 'Address updated.');
    }

    public function destroy(Address $address): RedirectResponse
    {
        $this->authorize('delete', $address);
        $address->delete();

        return back()->with('success', 'Address removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAddress(Request $request): array
    {
        return $request->validate([
            'type' => ['required', 'in:shipping,billing'],
            'full_name' => ['required', 'string', 'max:191'],
            'line_1' => ['required', 'string', 'max:191'],
            'line_2' => ['nullable', 'string', 'max:191'],
            'city' => ['required', 'string', 'max:120'],
            'county' => ['nullable', 'string', 'max:120'],
            'postcode' => [
                'required',
                'string',
                'max:16',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! UkPostcode::isValid($value)) {
                        $fail('Please enter a valid UK postcode (e.g. E1 6RF).');
                    }
                },
            ],
            'phone' => ['nullable', 'string', 'max:32'],
            'is_default_shipping' => ['boolean'],
            'is_default_billing' => ['boolean'],
        ]);
    }
}
