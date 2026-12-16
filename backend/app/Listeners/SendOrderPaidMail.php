<?php

namespace App\Listeners;

use App\Events\OrderPaid;
use App\Mail\OrderPaidMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

/**
 * Laravel ga sam povezuje sa događajem, po tipu argumenta metode handle().
 *
 * ShouldQueue: email šalje `php artisan queue:work`, a ne zahtev kupca. Ako mejl
 * server ne radi, kupac i dalje vidi da je plaćanje uspelo, a slanje se ponavlja.
 */
class SendOrderPaidMail implements ShouldQueue
{
    public int $tries = 3;

    /** Pauza između pokušaja, u sekundama. */
    public int $backoff = 60;

    public function handle(OrderPaid $event): void
    {
        Mail::to($event->order->user)->send(new OrderPaidMail($event->order));
    }
}
