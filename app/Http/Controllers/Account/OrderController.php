<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoices,
    ) {}

    public function index(Request $request): Response
    {
        $orders = $request->user()?->orders()
            ->withCount('items')
            ->latest('placed_at')
            ->paginate(10)
            ->through(fn (Order $order): array => [
                'number' => $order->number,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'status_color' => $order->status->color(),
                'payment_status' => $order->payment_status->value,
                'total_pence' => $order->total_pence,
                'items_count' => $order->items_count,
                'placed_at' => $order->placed_at?->format('d/m/Y'),
            ]);

        return Inertia::render('Account/Orders/Index', [
            'orders' => $orders,
        ]);
    }

    public function show(string $number): Response
    {
        $order = Order::query()
            ->with(['items', 'shippingAddress', 'statusHistories', 'shipments', 'invoice', 'returns'])
            ->where('number', $number)
            ->firstOrFail();

        $this->authorize('view', $order);

        $activeReturn = $order->returns
            ->whereIn('status', [ReturnStatus::Requested, ReturnStatus::Approved, ReturnStatus::Received])
            ->sortByDesc('id')
            ->first();

        $canRequestReturn = $activeReturn === null
            && ! in_array($order->status, [OrderStatus::AwaitingPayment, OrderStatus::Cancelled, OrderStatus::Refunded], true);

        return Inertia::render('Account/Orders/Show', [
            'order' => [
                'number' => $order->number,
                'email' => $order->email,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'payment_status' => $order->payment_status->value,
                'subtotal_pence' => $order->subtotal_pence,
                'discount_pence' => $order->discount_pence,
                'shipping_pence' => $order->shipping_pence,
                'tax_pence' => $order->tax_pence,
                'total_pence' => $order->total_pence,
                'shipping_method_name' => $order->shipping_method_name,
                'placed_at' => $order->placed_at?->format('d/m/Y H:i'),
                'items' => $order->items,
                'shipping_address' => $order->shippingAddress,
                'shipments' => $order->shipments,
                'timeline' => $order->statusHistories->map(fn ($h): array => [
                    'status' => $h->to_status,
                    'note' => $h->note,
                    'created_at' => $h->created_at?->format('d/m/Y H:i'),
                ])->values()->all(),
                'has_invoice' => $order->invoice !== null,
                'can_request_return' => $canRequestReturn,
                'active_return' => $activeReturn ? [
                    'id' => $activeReturn->id,
                    'status' => $activeReturn->status->value,
                    'status_label' => $activeReturn->status->label(),
                    'reason' => $activeReturn->reason,
                ] : null,
            ],
        ]);
    }

    public function invoice(string $number): HttpResponse
    {
        $order = Order::query()->where('number', $number)->firstOrFail();
        $this->authorize('view', $order);

        return $this->invoices->renderPdf($order)->download("invoice-{$order->number}.pdf");
    }
}
