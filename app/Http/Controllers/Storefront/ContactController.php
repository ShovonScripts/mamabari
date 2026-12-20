<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Mail\ContactMessageReceivedMail;
use App\Models\ContactMessage;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function index(SettingsService $settings): Response
    {
        return Inertia::render('Contact', [
            'storeEmail' => (string) $settings->get('support_email', 'support@mamabari.co.uk'),
            'storePhone' => (string) $settings->get('store_phone', ''),
            'storeAddress' => (string) $settings->get('store_address', ''),
        ]);
    }

    public function store(Request $request, SettingsService $settings): RedirectResponse
    {
        // Honeypot check: silently succeed for bots
        if (filled($request->input('website'))) {
            return back()->with('success', 'Thank you for your message. Our team will reply shortly.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191'],
            'subject' => ['required', 'string', 'max:191'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        $message = ContactMessage::query()->create([
            ...$validated,
            'status' => 'new',
        ]);

        $adminEmail = (string) $settings->get('support_email', 'support@mamabari.co.uk');
        Mail::to($adminEmail)->queue(new ContactMessageReceivedMail($message));

        return back()->with('success', 'Thank you for getting in touch. We aim to reply within 1 working day.');
    }
}
