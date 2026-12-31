<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use App\Models\OrderReturn;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReturnStatusMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function __construct(
        public readonly Order $order,
        public readonly OrderReturn $orderReturn,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Return update for order {$this->order->number} – {$this->orderReturn->status->label()}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.return-status',
            with: [
                'order' => $this->order,
                'orderReturn' => $this->orderReturn,
            ],
        );
    }
}
