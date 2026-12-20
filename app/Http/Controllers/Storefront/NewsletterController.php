<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Mail\NewsletterConfirmMail;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class NewsletterController extends Controller
{
    public function subscribe(Request $request): RedirectResponse
    {
        // Honeypot check
        if (filled($request->input('website'))) {
            return back()->with('success', 'Please check your email to confirm your subscription.');
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:191'],
        ]);

        $email = strtolower(trim($validated['email']));
        $existing = NewsletterSubscriber::query()->where('email', $email)->first();

        if ($existing !== null && $existing->confirmed_at !== null && $existing->unsubscribed_at === null) {
            return back()->with('success', 'You are already subscribed to the Mamabari newsletter.');
        }

        $token = Str::random(48);

        $subscriber = NewsletterSubscriber::query()->updateOrCreate(
            ['email' => $email],
            [
                'confirmation_token' => $token,
                'confirmed_at' => null,
                'unsubscribed_at' => null,
            ],
        );

        Mail::to($subscriber->email)->queue(new NewsletterConfirmMail($subscriber));

        return back()->with('success', 'Please check your email to confirm your newsletter subscription.');
    }

    public function confirm(string $token): RedirectResponse
    {
        $subscriber = NewsletterSubscriber::query()->where('confirmation_token', $token)->firstOrFail();

        $subscriber->update([
            'confirmed_at' => now(),
            'confirmation_token' => Str::random(48),
            'unsubscribed_at' => null,
        ]);

        return redirect('/')->with('success', 'Thank you — your newsletter subscription is confirmed.');
    }

    public function unsubscribe(string $token): RedirectResponse
    {
        $subscriber = NewsletterSubscriber::query()->where('confirmation_token', $token)->firstOrFail();
        $subscriber->update(['unsubscribed_at' => now()]);

        return redirect('/')->with('success', 'You have been unsubscribed from the Mamabari newsletter.');
    }
}
