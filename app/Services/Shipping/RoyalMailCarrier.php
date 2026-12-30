<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Models\Order;

/**
 * Safe Royal Mail Click & Drop integration adapter.
 * Awaiting live credentials (`ROYAL_MAIL_API_KEY`) before external API calls are enabled.
 */
class RoyalMailCarrier implements ShippingCarrier
{
    public function code(): string
    {
        return 'royal_mail';
    }

    public function name(): string
    {
        return 'Royal Mail Click & Drop';
    }

    public function isConfigured(): bool
    {
        $apiKey = (string) config('services.royal_mail.api_key', '');

        return trim($apiKey) !== '';
    }

    public function createShipment(Order $order): array
    {
        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'tracking_number' => null,
                'tracking_url' => null,
                'label_path' => null,
                'message' => 'Royal Mail API credentials are not configured. Set ROYAL_MAIL_API_KEY in .env or use manual dispatch.',
            ];
        }

        // Credentials present, live API endpoint mapping pending sandbox verification.
        return [
            'ok' => false,
            'tracking_number' => null,
            'tracking_url' => null,
            'label_path' => null,
            'message' => 'Royal Mail sandbox/live label generation requires verified Click & Drop account mapping.',
        ];
    }
}
