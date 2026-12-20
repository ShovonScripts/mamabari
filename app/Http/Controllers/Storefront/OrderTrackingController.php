<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderTrackingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Orders/Track', [
            'order' => null,
        ]);
    }

    public function lookup(Request $request): Response
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:32'],
            'email' => ['required', 'email'],
        ]);

        $order = Order::query()
            ->with(['shipments', 'statusHistories'])
            ->where('number', strtoupper(trim($validated['order_number'])))
            ->where('email', strtolower(trim($validated['email'])))
            ->first();

        return Inertia::render('Orders/Track', [
            'order' => $order ? [
                'number' => $order->number,
                'status_label' => $order->status->label(),
                'placed_at' => $order->placed_at?->format('d/m/Y H:i'),
                'total_pence' => $order->total_pence,
                'shipments' => $order->shipments,
                'timeline' => $order->statusHistories->map(fn ($h): array => [
                    'status' => $h->to_status,
                    'note' => $h->note,
                    'created_at' => $h->created_at?->format('d/m/Y H:i'),
                ])->values()->all(),
            ] : null,
            'notFound' => $order === null,
        ]);
    }
}
