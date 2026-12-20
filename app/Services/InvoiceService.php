<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Invoice;
use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    public function ensureInvoice(Order $order): Invoice
    {
        if ($order->invoice !== null) {
            return $order->invoice;
        }

        return DB::transaction(function () use ($order): Invoice {
            $year = now()->format('Y');
            $prefix = "INV-{$year}-";
            $latest = Invoice::query()
                ->where('number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('number');

            $nextSeq = 1;
            if (is_string($latest) && str_starts_with($latest, $prefix)) {
                $nextSeq = ((int) substr($latest, strlen($prefix))) + 1;
            }

            return Invoice::query()->create([
                'order_id' => $order->id,
                'number' => sprintf('%s%06d', $prefix, $nextSeq),
                'issued_at' => now(),
            ]);
        });
    }

    public function renderPdf(Order $order): DomPdfInstance
    {
        $order->loadMissing(['items', 'shippingAddress', 'billingAddress', 'invoice']);
        $invoice = $this->ensureInvoice($order);

        return Pdf::loadView('pdf.invoice', [
            'order' => $order,
            'invoice' => $invoice,
            'store' => [
                'name' => (string) $this->settings->get('store_legal_name', 'Mamabari Ltd'),
                'address' => (string) $this->settings->get('store_address', '14 Brick Lane, London, E1 6RF, United Kingdom'),
                'email' => (string) $this->settings->get('support_email', 'support@mamabari.co.uk'),
                'company_number' => (string) $this->settings->get('company_registration_number', ''),
                'vat_number' => (string) $this->settings->get('vat_number', ''),
            ],
        ]);
    }
}
