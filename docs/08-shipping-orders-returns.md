# 08 – Shipping, Orders, Returns and Refunds

## Shipping model
1. Determine **zone** from delivery postcode (prefix match against `shipping_zone_postcodes`; default zone "UK Mainland").
2. List active **methods** for the zone with calculated **rate** (flat / by weight / by subtotal band).
3. Apply **free shipping** if basket subtotal ≥ threshold (per method or global setting) or a `free_shipping` coupon applies.
4. Show estimated delivery window (business days min–max, excludes weekends; optional cut-off time).

Initial zones: UK Mainland, Scottish Highlands & Islands, Northern Ireland, Channel Islands/Isle of Man (separate rates or disabled). International can be enabled later by adding zones.
Default methods (seed, editable): Standard (3–5 days), Express (1–2 days), Next Day (order before cut-off).
`ShippingProvider` interface allows later integration with Royal Mail / DPD / Evri for labels and tracking; v1 = manual tracking numbers entered by admin.

## Order lifecycle
```
pending → paid → processing → shipped → delivered → completed
            ↘ cancelled     ↘ partially_shipped
delivered → return_requested → returned
any paid state → refunded / partially_refunded
```
Enums: `OrderStatus`, `PaymentStatus` (`unpaid/paid/failed/partially_refunded/refunded`), `FulfilmentStatus` (`unfulfilled/partial/fulfilled`).
Every transition goes through `OrderStateMachine`/Action, writes `order_status_histories`, and triggers notifications where defined.

## Notifications (queued, British English, branded HTML + plain text)
Order confirmation (with invoice PDF) · Payment failed · Order processing · Shipped (carrier + tracking link) · Delivered · Return requested/approved/rejected/received · Refund issued · Review request (7 days after delivery) · Password reset · Verify email · Admin: new order, low stock, return request, new contact message.

## Order tracking
Customer sees a timeline in their account; guests can use "Track order" with order number + email. Tracking link from carrier when available.

## Stock handling
- Reserve stock when order is created (pending), confirm on payment, release on cancel/expiry.
- Prevent overselling with DB transactions and `lockForUpdate()` on stock rows.
- Return restock is an explicit admin choice.

## Returns workflow
1. Customer requests return from order page within allowed window (14 + 14 days logic; admin can override), selecting items, quantities, reason.
2. Admin approves/rejects (with note). Approval emails return instructions/label.
3. Admin marks **received** after inspection (condition recorded).
4. Admin issues refund (full/partial, may deduct for diminished value if goods mishandled) → Stripe refund → status `refunded`.
5. Items optionally restocked.
Non-returnable items (`is_returnable=false`) are excluded with explanation.

## Documents
- **Invoice PDF** (number sequence, VAT breakdown) and **packing slip** generated from admin and emailed to customer.
