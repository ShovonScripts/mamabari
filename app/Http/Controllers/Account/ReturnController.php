<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReturnController extends Controller
{
    public function store(Request $request, string $number, ReturnService $returns): RedirectResponse
    {
        $order = Order::query()->with('items')->where('number', $number)->firstOrFail();
        $this->authorize('view', $order);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:191'],
            'customer_comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $items = $order->items->map(fn ($item): array => [
            'order_item_id' => $item->id,
            'quantity' => $item->quantity,
        ])->values()->all();

        $returns->requestReturn(
            order: $order,
            user: $request->user(),
            reason: $validated['reason'],
            customerComment: $validated['customer_comment'] ?? null,
            items: $items,
        );

        return back()->with('success', 'Your return request has been submitted. We will email you with next steps.');
    }
}
