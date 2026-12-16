<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Označava porudžbinu kao refundiranu i vraća proizvode na stanje.
 *
 * Poziva se tek pošto je Stripe vratio novac. Idempotentna je: drugi poziv za istu
 * porudžbinu ne radi ništa, pa se stanje ne povećava dva puta.
 */
class MarkOrderAsRefunded
{
    public function handle(Order $order): Order
    {
        DB::transaction(function () use ($order) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);

            if (! $locked->isRefundable()) {
                return;
            }

            $locked->update(['status' => Order::STATUS_REFUNDED]);

            // Isti redosled zaključavanja proizvoda kao u MarkOrderAsPaid.
            foreach ($locked->items()->whereNotNull('product_id')->orderBy('product_id')->get() as $item) {
                Product::whereKey($item->product_id)->increment('stock', $item->quantity);
            }
        });

        return $order->refresh();
    }
}
