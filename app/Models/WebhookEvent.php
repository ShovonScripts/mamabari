<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $provider
 * @property string $event_id
 * @property string $type
 * @property ?string $payment_reference
 * @property string $status
 * @property ?array<string, mixed> $payload
 * @property ?string $error_message
 * @property ?Carbon $processed_at
 */
class WebhookEvent extends Model
{
    protected $fillable = [
        'provider',
        'event_id',
        'type',
        'payment_reference',
        'status',
        'payload',
        'error_message',
        'processed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
