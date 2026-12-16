<?php

namespace App\Actions;

use App\Events\OrderPaid;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * JEDINO mesto u aplikaciji koje porudžbinu označava kao plaćenu.
 *
 * Poziva se tek pošto je plaćanje provereno kod Stripe-a: iz verify rute (Deo 2)
 * i iz webhook-a (Deo 3). Njih dvoje mogu da stignu u isto vreme, pa je akcija
 * idempotentna: drugi poziv za istu porudžbinu ne radi ništa.
 */
class MarkOrderAsPaid
{
    public function handle(Order $order, ?string $paymentIntentId): Order
    {
        DB::transaction(function () use ($order, $paymentIntentId) {
            // Red se zaključava i čita ponovo iz baze: ako verify i webhook stignu
            // istovremeno, drugi čeka prvog i onda vidi da je već plaćeno.
            $locked = Order::lockForUpdate()->findOrFail($order->id);

            // paid, shipped i refunded znače da je uplata već obrađena. Otkazana sme
            // da postane plaćena: ako je Stripe naplatio, to ne smemo da izgubimo.
            if (! in_array($locked->status, [Order::STATUS_PENDING, Order::STATUS_CANCELLED], true)) {
                return;
            }

            $locked->update([
                'status' => Order::STATUS_PAID,
                'paid_at' => now(),
                'stripe_payment_intent_id' => $paymentIntentId,
            ]);

            $this->decreaseStock($locked);

            // Listener-i se pokreću tek kada se transakcija uspešno završi.
            OrderPaid::dispatch($locked);
        });

        return $order->refresh();
    }

    private function decreaseStock(Order $order): void
    {
        // Uvek isti redosled zaključavanja proizvoda, da se dve uplate ne bi međusobno blokirale.
        foreach ($order->items()->whereNotNull('product_id')->orderBy('product_id')->get() as $item) {
            $product = Product::lockForUpdate()->find($item->product_id);

            if (! $product) {
                continue;
            }

            // Dva kupca mogu istovremeno da plate poslednji komad. Novac je već naplaćen,
            // pa porudžbina mora ostati plaćena, a stanje ne sme u minus.
            if ($product->stock < $item->quantity) {
                Log::warning('Plaćeno je više komada nego što ima na stanju.', [
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'stock' => $product->stock,
                    'quantity' => $item->quantity,
                ]);
            }

            $product->update(['stock' => max(0, $product->stock - $item->quantity)]);
        }
    }
}
