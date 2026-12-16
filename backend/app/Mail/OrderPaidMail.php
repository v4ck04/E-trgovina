<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Potvrda kupcu da je porudžbina plaćena.
 */
class OrderPaidMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Porudžbina #{$this->order->id} je plaćena");
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.order-paid',
            with: [
                'items' => $this->order->items,
                'ordersUrl' => rtrim(config('store.frontend_url'), '/').'/orders',
                'price' => fn (int $cents) => number_format($cents / 100, 2, ',', '.').' '.strtoupper($this->order->currency),
            ],
        );
    }
}
