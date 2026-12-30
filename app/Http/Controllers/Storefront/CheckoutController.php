<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ShippingMethod;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\Payment\PaymentGateway;
use App\Services\PricingService;
use App\Services\ShippingService;
use App\Support\UkPostcode;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly PricingService $pricingService,
        private readonly ShippingService $shippingService,
        private readonly OrderService $orderService,
        private readonly PaymentGateway $paymentGateway,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        $cart = $this->cartService->resolveFromRequest($request);
        $this->cartService->validateAndSync($cart);

        if ($cart->items()->count() === 0) {
            return redirect('/basket')->with('error', 'Your basket is empty.');
        }

        $user = $request->user();
        $addresses = $user !== null ? $user->addresses()->get() : collect();
        $defaultAddress = $addresses->firstWhere('is_default_shipping', true) ?? $addresses->first();
        $initialPostcode = $defaultAddress->postcode ?? 'E1 6RF';

        $calc = $this->pricingService->calculateCart($cart, null, $user);
        $afterDiscount = max(0, $calc['subtotal_pence'] - $calc['discount_pence']);

        $shippingQuotes = $this->shippingService->quote(
            postcode: $initialPostcode,
            subtotalAfterDiscountPence: $afterDiscount,
            totalWeightGrams: $calc['total_weight_grams'],
            freeShippingCoupon: $calc['free_shipping_by_coupon'],
        );

        return Inertia::render('Checkout/Index', [
            'addresses' => $addresses,
            'shippingQuotes' => $shippingQuotes,
            'stripeKey' => (string) config('payments.stripe.key', ''),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:191'],
            'shipping_method_id' => ['required', 'integer', 'exists:shipping_methods,id'],
            'shipping_address.full_name' => ['required', 'string', 'max:191'],
            'shipping_address.line_1' => ['required', 'string', 'max:191'],
            'shipping_address.line_2' => ['nullable', 'string', 'max:191'],
            'shipping_address.city' => ['required', 'string', 'max:120'],
            'shipping_address.county' => ['nullable', 'string', 'max:120'],
            'shipping_address.postcode' => [
                'required',
                'string',
                'max:16',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! UkPostcode::isValid($value)) {
                        $fail('Please enter a valid UK postcode (e.g. E1 6RF).');
                    }
                },
            ],
            'shipping_address.phone' => ['nullable', 'string', 'max:32'],
            'customer_note' => ['nullable', 'string', 'max:500'],
            'marketing_consent' => ['boolean'],
            'accept_terms' => ['accepted'],
        ]);

        $validated['email'] = strtolower(trim($validated['email']));
        $validated['shipping_address']['postcode'] = UkPostcode::normalise($validated['shipping_address']['postcode']);

        $cart = $this->cartService->resolveFromRequest($request);
        $this->cartService->validateAndSync($cart);
        $shippingMethod = ShippingMethod::query()->where('is_active', true)->findOrFail($validated['shipping_method_id']);

        $zone = $this->shippingService->resolveZone($validated['shipping_address']['postcode']);
        if ($zone === null || $shippingMethod->zone_id !== $zone->id) {
            return response()->json([
                'message' => 'The selected delivery method is not valid for your UK postcode.',
                'errors' => [
                    'shipping_method_id' => ['Please choose a delivery method available for your postcode.'],
                ],
            ], 422);
        }

        try {
            $order = $this->orderService->createFromCart(
                cart: $cart,
                shippingMethod: $shippingMethod,
                checkoutData: $validated,
                user: $request->user(),
                ipAddress: $request->ip(),
            );
        } catch (InsufficientStockException|RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        try {
            $paymentSession = $this->paymentGateway->createPayment($order);
        } catch (Throwable $e) {
            report($e);
            $this->orderService->cancel($order, $request->user(), 'Payment session creation failed.');

            return response()->json([
                'message' => 'Payment service is temporarily unavailable. Please try again shortly.',
            ], 503);
        }

        // Remember order number in session so guest purchaser can view completion & status
        $recentOrders = array_values(array_unique([
            ...((array) $request->session()->get('recent_order_numbers', [])),
            $order->number,
        ]));
        $request->session()->put('recent_order_numbers', array_slice($recentOrders, -10));

        // Clear basket once order is created and stock reserved
        $cart->items()->delete();
        $cart->update(['coupon_id' => null]);

        return response()->json([
            'order_number' => $order->number,
            'client_secret' => $paymentSession->clientSecret,
            'total_pence' => $order->total_pence,
        ], 201);
    }

    public function complete(Request $request): Response
    {
        $orderNumber = (string) $request->query('order', '');
        $order = Order::query()
            ->with(['items', 'shippingAddress', 'invoice'])
            ->where('number', $orderNumber)
            ->firstOrFail();

        $this->authorizeOrderAccess($request, $order);

        return Inertia::render('Checkout/Complete', [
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
                'items' => $order->items,
                'shipping_address' => $order->shippingAddress,
                'has_invoice' => $order->invoice !== null,
            ],
        ]);
    }

    public function status(Request $request, string $number): JsonResponse
    {
        $order = Order::query()->where('number', $number)->firstOrFail();
        $this->authorizeOrderAccess($request, $order);

        return response()->json([
            'status' => $order->status->value,
            'payment_status' => $order->payment_status->value,
        ]);
    }

    private function authorizeOrderAccess(Request $request, Order $order): void
    {
        $user = $request->user();
        if ($user !== null && ($user->hasRole('super_admin') || $user->can('manage_orders'))) {
            return;
        }

        // Logged-in customer orders must be accessed by their owner
        if ($order->user_id !== null) {
            if ($user !== null && $order->user_id === $user->id) {
                return;
            }

            abort(403, 'You are not authorised to view this order.');
        }

        // Guest orders are accessible only within the session that placed them
        $recentOrders = (array) $request->session()->get('recent_order_numbers', []);
        if (in_array($order->number, $recentOrders, true)) {
            return;
        }

        abort(403, 'You are not authorised to view this order.');
    }
}
