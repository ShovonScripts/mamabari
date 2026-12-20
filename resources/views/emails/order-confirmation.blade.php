<!DOCTYPE html>
<html lang="en-GB">
<body style="font-family: Arial, sans-serif; color: #1C1B1A; background: #F7F3EC; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #FFFFFF; padding: 28px; border-radius: 10px; border: 1px solid #E7E1D7;">
        <h1 style="color: #0B5D3B; margin-top: 0;">Thank you for your order</h1>
        <p>We have received your payment and are preparing your order <strong>{{ $order->number }}</strong>.</p>

        <table style="width: 100%; border-collapse: collapse; margin: 16px 0;">
            @foreach($order->items as $item)
                <tr>
                    <td style="padding: 8px 0; border-bottom: 1px solid #E7E1D7;">
                        {{ $item->name }} × {{ $item->quantity }}
                    </td>
                    <td style="padding: 8px 0; border-bottom: 1px solid #E7E1D7; text-align: right;">
                        {{ \App\Support\Money::ofPence($item->total_pence)->format() }}
                    </td>
                </tr>
            @endforeach
        </table>

        <p><strong>Total paid:</strong> {{ \App\Support\Money::ofPence($order->total_pence)->format() }} (incl. UK VAT where applicable)</p>
        <p>Your VAT invoice is attached to this email as a PDF.</p>
        <p style="font-size: 12px; color: #5E5A55;">
            Returns: Under UK consumer law, you have 14 days from delivery to cancel your order and a further 14 days to return eligible items.
        </p>
    </div>
</body>
</html>
