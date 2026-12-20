<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8" />
    <title>Invoice {{ $invoice->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1C1B1A; margin: 24px; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #0B5D3B; padding-bottom: 12px; margin-bottom: 20px; }
        .brand { font-size: 22px; font-weight: bold; color: #0B5D3B; }
        .muted { color: #5E5A55; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border-bottom: 1px solid #E7E1D7; padding: 8px 6px; text-align: left; }
        th { background-color: #F7F3EC; font-weight: bold; }
        .right { text-align: right; }
        .totals { width: 260px; margin-left: auto; margin-top: 16px; }
        .totals td { border: none; padding: 4px 6px; }
        .grand-total { font-size: 14px; font-weight: bold; border-top: 2px solid #1C1B1A !important; padding-top: 8px !important; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <div class="brand">Mamabari</div>
            <div class="muted">{{ $store['name'] }}</div>
            <div class="muted">{{ $store['address'] }}</div>
            @if($store['company_number'])
                <div class="muted">Company No: {{ $store['company_number'] }}</div>
            @endif
            @if($store['vat_number'])
                <div class="muted">VAT Reg No: {{ $store['vat_number'] }}</div>
            @endif
        </div>
        <div class="right">
            <h2 style="margin:0;">INVOICE</h2>
            <div class="muted">Invoice No: <strong>{{ $invoice->number }}</strong></div>
            <div class="muted">Order No: <strong>{{ $order->number }}</strong></div>
            <div class="muted">Date: {{ $invoice->issued_at->format('d/m/Y') }}</div>
        </div>
    </div>

    @if($order->shippingAddress)
        <p>
            <strong>Deliver to:</strong><br />
            {{ $order->shippingAddress->full_name }}<br />
            {{ $order->shippingAddress->line_1 }}
            @if($order->shippingAddress->line_2), {{ $order->shippingAddress->line_2 }}@endif<br />
            {{ $order->shippingAddress->city }}@if($order->shippingAddress->county), {{ $order->shippingAddress->county }}@endif, {{ $order->shippingAddress->postcode }}<br />
            United Kingdom
        </p>
    @endif

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>SKU</th>
                <th class="right">Qty</th>
                <th class="right">Unit</th>
                <th class="right">VAT</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>
                        {{ $item->name }}
                        @if($item->variant_label)
                            <div class="muted">{{ $item->variant_label }}</div>
                        @endif
                    </td>
                    <td>{{ $item->sku ?? '—' }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ \App\Support\Money::ofPence($item->unit_price_pence)->format() }}</td>
                    <td class="right">{{ number_format($item->tax_rate_bps / 100, 0) }}%</td>
                    <td class="right">{{ \App\Support\Money::ofPence($item->total_pence)->format() }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal</td>
            <td class="right">{{ \App\Support\Money::ofPence($order->subtotal_pence)->format() }}</td>
        </tr>
        @if($order->discount_pence > 0)
            <tr>
                <td>Discount ({{ $order->coupon_code }})</td>
                <td class="right">-{{ \App\Support\Money::ofPence($order->discount_pence)->format() }}</td>
            </tr>
        @endif
        <tr>
            <td>Delivery ({{ $order->shipping_method_name ?? 'Standard' }})</td>
            <td class="right">{{ \App\Support\Money::ofPence($order->shipping_pence)->format() }}</td>
        </tr>
        <tr>
            <td class="muted">Included UK VAT</td>
            <td class="right muted">{{ \App\Support\Money::ofPence($order->tax_pence)->format() }}</td>
        </tr>
        <tr>
            <td class="grand-total">Total Paid</td>
            <td class="right grand-total">{{ \App\Support\Money::ofPence($order->total_pence)->format() }}</td>
        </tr>
    </table>

    <p class="muted" style="margin-top: 32px;">
        Thank you for shopping with Mamabari. Under UK Consumer Contracts Regulations, you have 14 days from delivery to cancel and a further 14 days to return eligible items. Support: {{ $store['email'] }}.
    </p>
</body>
</html>
