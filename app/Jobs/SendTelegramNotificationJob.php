<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\TelegramNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendTelegramNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly string $htmlText,
    ) {}

    public function handle(TelegramNotificationService $telegram): void
    {
        $result = $telegram->deliverNow($this->htmlText);

        if (! $result['ok']) {
            Log::warning('Queued Telegram notification failed', [
                'message' => $result['message'],
            ]);
            $this->fail(new \RuntimeException($result['message']));
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error('SendTelegramNotificationJob permanently failed', [
            'error' => $exception->getMessage(),
        ]);
    }
}
