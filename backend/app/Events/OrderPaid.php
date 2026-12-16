<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Porudžbina je upravo postala plaćena (proverom kod Stripe-a).
 *
 * Šalje ga akcija koja označava porudžbinu kao plaćenu (Deo 2: verify, Deo 3: webhook).
 * Deo 3 kači listener koji kupcu šalje email potvrdu.
 *
 * ShouldDispatchAfterCommit: ako se event pošalje unutar DB transakcije, listener-i
 * se pokreću tek kada se transakcija uspešno završi. Tako kupac ne dobije email
 * za uplatu koja je na kraju poništena (rollback).
 */
class OrderPaid implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Order $order) {}
}
