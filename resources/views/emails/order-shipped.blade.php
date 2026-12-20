<!DOCTYPE html>
<html lang="en-GB">
<body style="font-family: Arial, sans-serif; color: #1C1B1A; background: #F7F3EC; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #FFFFFF; padding: 28px; border-radius: 10px; border: 1px solid #E7E1D7;">
        <h1 style="color: #0B5D3B; margin-top: 0;">Your order is on its way</h1>
        <p>Good news! Your Mamabari order <strong>{{ $order->number }}</strong> has been dispatched via <strong>{{ $shipment->carrier }}</strong>.</p>
        @if($shipment->tracking_number)
            <p><strong>Tracking reference:</strong> {{ $shipment->tracking_number }}</p>
        @endif
        @if($shipment->tracking_url)
            <p><a href="{{ $shipment->tracking_url }}" style="color: #0B5D3B;">Track your parcel</a></p>
        @endif
    </div>
</body>
</html>
