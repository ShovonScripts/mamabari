<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Models\Order;

/**
 * Abstraction layer for UK shipping carrier API integrations (Royal Mail, DPD, Evri).
 * Credentials must live in environment variables — never expose them in Admin UI.
 */
interface ShippingCarrier
{
    public function code(): string;

    public function name(): string;

    public function isConfigured(): bool;

    /**
     * @return array{ok: bool, tracking_number: ?string, tracking_url: ?string, label_path: ?string, message: string}
     */
    public function createShipment(Order $order): array;
}
