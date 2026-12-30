<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use App\Models\OrderAddress;
use App\Support\Money;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Order Summary')
                    ->columns(3)
                    ->schema([
                        Placeholder::make('number_display')
                            ->label('Order Number')
                            ->content(fn (?Order $record): string => $record->number ?? '—'),
                        Placeholder::make('status_display')
                            ->label('Order Status')
                            ->content(fn (?Order $record): string => $record?->status->label() ?? '—'),
                        Placeholder::make('payment_status_display')
                            ->label('Payment Status')
                            ->content(fn (?Order $record): string => $record?->payment_status->label() ?? '—'),
                        Placeholder::make('placed_at_display')
                            ->label('Placed At (UK)')
                            ->content(fn (?Order $record): string => $record?->placed_at?->timezone('Europe/London')->format('d/m/Y H:i') ?? '—'),
                        Placeholder::make('paid_at_display')
                            ->label('Paid At (UK)')
                            ->content(fn (?Order $record): string => $record?->paid_at?->timezone('Europe/London')->format('d/m/Y H:i') ?? 'Not paid yet'),
                        Placeholder::make('shipping_method_display')
                            ->label('Delivery Method')
                            ->content(fn (?Order $record): string => $record->shipping_method_name ?? '—'),
                        Placeholder::make('customer_note_display')
                            ->label('Customer Delivery Note')
                            ->content(fn (?Order $record): string => filled($record?->customer_note) ? (string) $record->customer_note : 'None')
                            ->columnSpanFull(),
                        Textarea::make('admin_note')
                            ->label('Internal Admin Notes (not visible to customer)')
                            ->rows(3)
                            ->placeholder('Add staff notes, call logs, or packing instructions...')
                            ->columnSpanFull(),
                    ]),

                Section::make('Customer & Addresses')
                    ->columns(3)
                    ->schema([
                        Placeholder::make('customer_email_display')
                            ->label('Customer')
                            ->content(function (?Order $record): HtmlString {
                                if ($record === null) {
                                    return new HtmlString('—');
                                }

                                $name = $record->user->name ?? $record->shippingAddress->full_name ?? 'Guest';
                                $type = $record->user_id !== null ? 'Registered Account' : 'Guest Checkout';

                                return new HtmlString(
                                    '<strong>'.e($name).'</strong><br>'.
                                    e($record->email).'<br>'.
                                    '<span style="color:#6b7280;font-size:12px;">'.e($type).'</span>',
                                );
                            }),
                        Placeholder::make('shipping_address_display')
                            ->label('Shipping Address')
                            ->content(fn (?Order $record): HtmlString => self::formatAddress($record?->shippingAddress)),
                        Placeholder::make('billing_address_display')
                            ->label('Billing Address')
                            ->content(fn (?Order $record): HtmlString => self::formatAddress($record?->billingAddress)),
                    ]),

                Section::make('Order Items & Pricing Breakdown')
                    ->schema([
                        Placeholder::make('items_table')
                            ->label('')
                            ->content(function (?Order $record): HtmlString {
                                if ($record === null) {
                                    return new HtmlString('—');
                                }

                                $record->loadMissing(['items']);
                                $rows = '';
                                foreach ($record->items as $item) {
                                    $variant = $item->variant_label ? '<br><span style="color:#6b7280;font-size:12px;">'.e($item->variant_label).'</span>' : '';
                                    $sku = $item->sku ? '<br><span style="color:#6b7280;font-size:11px;">SKU: '.e($item->sku).'</span>' : '';
                                    $rows .= '<tr style="border-bottom:1px solid #e5e7eb;">'.
                                        '<td style="padding:8px 6px;"><strong>'.e($item->name).'</strong>'.$variant.$sku.'</td>'.
                                        '<td style="padding:8px 6px;text-align:center;">'.(int) $item->quantity.'</td>'.
                                        '<td style="padding:8px 6px;text-align:right;">'.e(Money::ofPence($item->unit_price_pence)->format()).'</td>'.
                                        '<td style="padding:8px 6px;text-align:right;">'.e(Money::ofPence($item->tax_pence)->format()).'</td>'.
                                        '<td style="padding:8px 6px;text-align:right;font-weight:600;">'.e(Money::ofPence($item->total_pence)->format()).'</td>'.
                                        '</tr>';
                                }

                                $couponLine = $record->coupon_code ? ' ('.e($record->coupon_code).')' : '';

                                return new HtmlString(
                                    '<table style="width:100%;border-collapse:collapse;font-size:13px;">'.
                                    '<thead><tr style="border-bottom:2px solid #d1d5db;text-align:left;color:#4b5563;">'.
                                    '<th style="padding:6px;">Item</th>'.
                                    '<th style="padding:6px;text-align:center;">Qty</th>'.
                                    '<th style="padding:6px;text-align:right;">Unit</th>'.
                                    '<th style="padding:6px;text-align:right;">VAT</th>'.
                                    '<th style="padding:6px;text-align:right;">Total</th>'.
                                    '</tr></thead><tbody>'.$rows.'</tbody></table>'.
                                    '<div style="margin-top:12px;display:flex;justify-content:flex-end;">'.
                                    '<table style="min-width:260px;font-size:13px;">'.
                                    '<tr><td style="padding:3px 8px;color:#4b5563;">Subtotal</td><td style="padding:3px 8px;text-align:right;">'.e(Money::ofPence($record->subtotal_pence)->format()).'</td></tr>'.
                                    '<tr><td style="padding:3px 8px;color:#4b5563;">Discount'.$couponLine.'</td><td style="padding:3px 8px;text-align:right;color:#0B5D3B;">-'.e(Money::ofPence($record->discount_pence)->format()).'</td></tr>'.
                                    '<tr><td style="padding:3px 8px;color:#4b5563;">Delivery</td><td style="padding:3px 8px;text-align:right;">'.e(Money::ofPence($record->shipping_pence)->format()).'</td></tr>'.
                                    '<tr><td style="padding:3px 8px;color:#4b5563;">Included UK VAT</td><td style="padding:3px 8px;text-align:right;">'.e(Money::ofPence($record->tax_pence)->format()).'</td></tr>'.
                                    '<tr style="border-top:2px solid #d1d5db;font-weight:700;font-size:15px;"><td style="padding:6px 8px;">Grand Total</td><td style="padding:6px 8px;text-align:right;">'.e(Money::ofPence($record->total_pence)->format()).'</td></tr>'.
                                    '</table></div>',
                                );
                            })
                            ->columnSpanFull(),
                    ]),

                Section::make('Payments & Refunds')
                    ->columns(2)
                    ->schema([
                        Placeholder::make('payments_display')
                            ->label('Payment Transactions')
                            ->content(function (?Order $record): HtmlString {
                                if ($record === null) {
                                    return new HtmlString('—');
                                }

                                $record->loadMissing(['payments']);
                                if ($record->payments->isEmpty()) {
                                    return new HtmlString('<span style="color:#6b7280;">No payment transactions recorded.</span>');
                                }

                                $lines = $record->payments->map(function ($p): string {
                                    $date = $p->paid_at?->timezone('Europe/London')->format('d/m/Y H:i') ?? 'Pending';

                                    return '<div style="padding:6px 0;border-bottom:1px solid #e5e7eb;font-size:13px;">'.
                                        '<strong>'.e(strtoupper($p->provider)).'</strong> · '.e(Money::ofPence($p->amount_pence)->format()).' · '.e($p->status->label()).'<br>'.
                                        '<span style="color:#6b7280;font-size:11px;">Ref: '.e($p->provider_payment_id).' · '.e($date).'</span>'.
                                        '</div>';
                                })->implode('');

                                return new HtmlString($lines);
                            }),
                        Placeholder::make('refunds_display')
                            ->label('Refunds Issued')
                            ->content(function (?Order $record): HtmlString {
                                if ($record === null) {
                                    return new HtmlString('—');
                                }

                                $record->loadMissing(['refunds']);
                                if ($record->refunds->isEmpty()) {
                                    return new HtmlString('<span style="color:#6b7280;">No refunds issued.</span>');
                                }

                                $lines = $record->refunds->map(function ($r): string {
                                    $reason = $r->reason ? ' — '.e($r->reason) : '';

                                    return '<div style="padding:6px 0;border-bottom:1px solid #e5e7eb;font-size:13px;">'.
                                        '<strong style="color:#B92B27;">'.e(Money::ofPence($r->amount_pence)->format()).'</strong> ('.e($r->status).')'.$reason.'<br>'.
                                        '<span style="color:#6b7280;font-size:11px;">Ref: '.e($r->provider_refund_id ?? 'N/A').'</span>'.
                                        '</div>';
                                })->implode('');

                                return new HtmlString($lines);
                            }),
                    ]),

                Section::make('Shipments & Status Timeline')
                    ->columns(2)
                    ->schema([
                        Placeholder::make('shipments_display')
                            ->label('Shipments & Tracking')
                            ->content(function (?Order $record): HtmlString {
                                if ($record === null) {
                                    return new HtmlString('—');
                                }

                                $record->loadMissing(['shipments']);
                                if ($record->shipments->isEmpty()) {
                                    return new HtmlString('<span style="color:#6b7280;">Not dispatched yet.</span>');
                                }

                                $lines = $record->shipments->map(function ($s): string {
                                    $tracking = $s->tracking_number ? ' · '.e($s->tracking_number) : '';
                                    $shipped = $s->shipped_at?->timezone('Europe/London')->format('d/m/Y H:i') ?? '—';
                                    $delivered = $s->delivered_at?->timezone('Europe/London')->format('d/m/Y H:i');
                                    $deliveredHtml = $delivered ? '<br><span style="color:#0B5D3B;font-size:11px;">Delivered: '.e($delivered).'</span>' : '';

                                    return '<div style="padding:6px 0;border-bottom:1px solid #e5e7eb;font-size:13px;">'.
                                        '<strong>'.e($s->carrier).'</strong>'.$tracking.'<br>'.
                                        '<span style="color:#6b7280;font-size:11px;">Dispatched: '.e($shipped).'</span>'.
                                        $deliveredHtml.
                                        '</div>';
                                })->implode('');

                                return new HtmlString($lines);
                            }),
                        Placeholder::make('timeline_display')
                            ->label('Order Status History')
                            ->content(function (?Order $record): HtmlString {
                                if ($record === null) {
                                    return new HtmlString('—');
                                }

                                $record->loadMissing(['statusHistories.user']);
                                if ($record->statusHistories->isEmpty()) {
                                    return new HtmlString('<span style="color:#6b7280;">No status changes recorded yet.</span>');
                                }

                                $lines = $record->statusHistories->map(function ($h): string {
                                    $date = $h->created_at?->timezone('Europe/London')->format('d/m/Y H:i') ?? '—';
                                    $actor = $h->user !== null ? ' by '.e($h->user->name) : '';
                                    $note = $h->note ? '<br><span style="color:#374151;">'.e($h->note).'</span>' : '';

                                    return '<div style="padding:6px 0;border-bottom:1px solid #e5e7eb;font-size:12px;">'.
                                        '<strong>'.e(ucwords(str_replace('_', ' ', $h->to_status))).'</strong>'.$actor.
                                        ' <span style="color:#6b7280;">('.e($date).')</span>'.
                                        $note.
                                        '</div>';
                                })->implode('');

                                return new HtmlString($lines);
                            }),
                    ]),
            ]);
    }

    private static function formatAddress(?OrderAddress $address): HtmlString
    {
        if ($address === null) {
            return new HtmlString('<span style="color:#6b7280;">Not recorded</span>');
        }

        $lines = array_filter([
            '<strong>'.e($address->full_name).'</strong>',
            e($address->line_1),
            filled($address->line_2) ? e($address->line_2) : null,
            e($address->city).(filled($address->county) ? ', '.e($address->county) : ''),
            e($address->postcode).' · '.e($address->country_code),
            filled($address->phone) ? 'Tel: '.e($address->phone) : null,
        ]);

        return new HtmlString(implode('<br>', $lines));
    }
}
