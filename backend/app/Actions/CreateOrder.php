<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pravi `pending` porudžbinu od stavki iz korpe.
 *
 * Iz zahteva se koriste samo product_id i quantity. Naziv i cena se uvek čitaju iz baze.
 * Stanje se ovde samo proverava, a smanjuje se tek posle uplate (MarkOrderAsPaid).
 */
class CreateOrder
{
    /** Najveći iznos koji Stripe prihvata u jednoj naplati (999.999,99). */
    private const MAX_TOTAL = 99_999_999;

    /**
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     *
     * @throws ValidationException
     */
    public function handle(User $user, array $items): Order
    {
        $products = Product::findMany(array_column($items, 'product_id'))->keyBy('id');
        $total = 0;
        $rows = [];

        foreach ($items as $item) {
            $product = $products->get($item['product_id']);
            $quantity = (int) $item['quantity'];

            $this->ensureAvailable($product, $quantity);

            $subtotal = $product->price * $quantity;
            $total += $subtotal;
            $rows[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => $product->price,
                'quantity' => $quantity,
                'subtotal' => $subtotal,
            ];
        }

        if ($total > self::MAX_TOTAL) {
            $this->fail('Iznos porudžbine je prevelik za plaćanje karticom.');
        }

        // Porudžbina i stavke se čuvaju zajedno: ili sve, ili ništa.
        return DB::transaction(function () use ($user, $total, $rows) {
            $order = Order::create([
                'user_id' => $user->id,
                'status' => Order::STATUS_PENDING,
                'total' => $total,
                'currency' => config('store.currency'),
            ]);
            $order->items()->createMany($rows);

            return $order;
        });
    }

    private function ensureAvailable(?Product $product, int $quantity): void
    {
        if (! $product) {
            $this->fail('Jedan od proizvoda iz korpe više ne postoji.');
        }

        if (! $product->is_active) {
            $this->fail("Proizvod „{$product->name}” više nije u prodaji.");
        }

        if ($product->stock < $quantity) {
            $this->fail("Proizvoda „{$product->name}” nema dovoljno na stanju (dostupno: {$product->stock}).");
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['items' => $message]);
    }
}
