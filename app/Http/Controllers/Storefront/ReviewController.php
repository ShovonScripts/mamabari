<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ReviewController extends Controller
{
    public function store(Request $request, string $slug, ReviewService $reviews): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            return redirect('/login');
        }

        $product = Product::query()->active()->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:191'],
            'body' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        try {
            $reviews->submit(
                product: $product,
                user: $user,
                rating: (int) $validated['rating'],
                title: $validated['title'] ?? null,
                body: $validated['body'],
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Thank you! Your review has been submitted for moderation.');
    }
}
