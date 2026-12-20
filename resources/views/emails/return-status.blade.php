<!DOCTYPE html>
<html lang="en-GB">
<body style="font-family: Arial, sans-serif; color: #1C1B1A; background: #F7F3EC; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #FFFFFF; padding: 28px; border-radius: 10px; border: 1px solid #E7E1D7;">
        <h1 style="color: #0B5D3B; margin-top: 0;">Return update</h1>
        <p>Your return request for order <strong>{{ $order->number }}</strong> is now: <strong>{{ $orderReturn->status->label() }}</strong>.</p>
        <p><strong>Reason:</strong> {{ $orderReturn->reason }}</p>
        @if($orderReturn->admin_note)
            <p><strong>Note from our team:</strong> {{ $orderReturn->admin_note }}</p>
        @endif
    </div>
</body>
</html>
