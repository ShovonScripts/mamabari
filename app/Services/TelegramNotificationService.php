<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\SendTelegramNotificationJob;
use App\Models\Order;
use App\Support\Money;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramNotificationService
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'telegram_enabled' => false,
            'telegram_bot_token' => '',
            'telegram_chat_id' => '',
            'telegram_notify_new_order' => true,
            'telegram_notify_payment_paid' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        $values = [];
        foreach ($this->defaults() as $key => $default) {
            $raw = $this->settings->get($key, $default);

            if ($key === 'telegram_bot_token' && is_string($raw) && str_starts_with($raw, 'enc:')) {
                try {
                    $raw = Crypt::decryptString(substr($raw, 4));
                } catch (Throwable) {
                    $raw = '';
                }
            }

            $values[$key] = $raw;
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveSettings(array $data): void
    {
        foreach ($this->defaults() as $key => $default) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            if (is_bool($default)) {
                $this->settings->set($key, (bool) $data[$key], 'notifications');
            } elseif ($key === 'telegram_bot_token') {
                $token = trim((string) $data[$key]);
                $stored = $token !== '' ? 'enc:'.Crypt::encryptString($token) : '';
                $this->settings->set($key, $stored, 'notifications');
            } else {
                $this->settings->set($key, trim((string) $data[$key]), 'notifications');
            }
        }
    }

    public function isConfigured(): bool
    {
        $cfg = $this->getSettings();

        return (bool) $cfg['telegram_enabled']
            && trim((string) $cfg['telegram_bot_token']) !== ''
            && trim((string) $cfg['telegram_chat_id']) !== '';
    }

    /**
     * Queue a Telegram HTML message so checkout and webhooks never block on Telegram API latency.
     */
    public function queueMessage(string $htmlText): void
    {
        try {
            SendTelegramNotificationJob::dispatch($htmlText);
        } catch (Throwable $e) {
            Log::warning('Failed to dispatch Telegram notification job', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Immediately deliver an HTML message via the Telegram Bot API (used by queued jobs & admin Test button).
     *
     * @return array{ok: bool, message: string}
     */
    public function deliverNow(string $htmlText, ?string $tokenOverride = null, ?string $chatIdOverride = null): array
    {
        $cfg = $this->getSettings();
        $token = trim($tokenOverride ?? (string) $cfg['telegram_bot_token']);
        $chatId = trim($chatIdOverride ?? (string) $cfg['telegram_chat_id']);

        if ($token === '' || $chatId === '') {
            return [
                'ok' => false,
                'message' => 'Please enter both a Telegram Bot Token and a Chat ID.',
            ];
        }

        try {
            $response = Http::timeout(8)
                ->connectTimeout(4)
                ->retry(2, 250, throw: false)
                ->asJson()
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $htmlText,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);

            if ($response->successful() && $response->json('ok') === true) {
                return [
                    'ok' => true,
                    'message' => 'Telegram message delivered successfully.',
                ];
            }

            $description = (string) ($response->json('description') ?? "HTTP {$response->status()}");

            return [
                'ok' => false,
                'message' => "Telegram API error: {$description}",
            ];
        } catch (Throwable $e) {
            Log::warning('Telegram notification failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'message' => "Connection failed: {$e->getMessage()}",
            ];
        }
    }

    /**
     * Backwards-compatible alias for admin test button.
     *
     * @return array{ok: bool, message: string}
     */
    public function sendMessage(string $htmlText, ?string $tokenOverride = null, ?string $chatIdOverride = null): array
    {
        return $this->deliverNow($htmlText, $tokenOverride, $chatIdOverride);
    }

    public function sendOrderPlaced(Order $order): void
    {
        $cfg = $this->getSettings();
        if (! $this->isConfigured() || ! (bool) $cfg['telegram_notify_new_order']) {
            return;
        }

        $order->loadMissing(['items', 'shippingAddress']);
        $customer = $order->shippingAddress->full_name ?? $order->email;
        $postcode = $order->shippingAddress->postcode ?? 'UK';
        $total = Money::ofPence($order->total_pence)->format();
        $adminUrl = rtrim((string) config('app.url'), '/')."/admin/orders/{$order->id}/edit";

        $lines = [
            '🛍 <b>New Order Received — Mamabari</b>',
            '',
            '<b>Order:</b> #'.e($order->number),
            '<b>Customer:</b> '.e($customer),
            '<b>Email:</b> '.e($order->email),
            '<b>Destination:</b> '.e($postcode),
            '<b>Items:</b> '.$order->items->sum('quantity'),
            '<b>Total:</b> '.e($total),
            '<b>Status:</b> '.e($order->status->label()),
            '',
            '<a href="'.e($adminUrl).'">Open Order in Admin →</a>',
        ];

        $this->queueMessage(implode("\n", $lines));
    }

    public function sendOrderPaid(Order $order): void
    {
        $cfg = $this->getSettings();
        if (! $this->isConfigured() || ! (bool) $cfg['telegram_notify_payment_paid']) {
            return;
        }

        $total = Money::ofPence($order->total_pence)->format();
        $adminUrl = rtrim((string) config('app.url'), '/')."/admin/orders/{$order->id}/edit";

        $lines = [
            '✅ <b>Payment Confirmed — Mamabari</b>',
            '',
            '<b>Order:</b> #'.e($order->number),
            '<b>Amount Paid:</b> '.e($total),
            '<b>Customer:</b> '.e($order->email),
            '',
            '<a href="'.e($adminUrl).'">Dispatch Order in Admin →</a>',
        ];

        $this->queueMessage(implode("\n", $lines));
    }
}
