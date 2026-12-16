<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use Stripe\Checkout\Session;
use Stripe\ErrorObject;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\UnknownApiErrorException;
use Stripe\Refund;
use Stripe\StripeClient;

/**
 * Jedino mesto koje razgovara sa Stripe Checkout-om.
 *
 * Klasa dolazi iz kontejnera, pa je testovi zamenjuju mock-om.
 * StripeClient (ključ i timeout) se podešava u AppServiceProvider-u.
 */
class StripeCheckoutService
{
    public function __construct(private readonly StripeClient $stripe) {}

    /**
     * Pravi Stripe stranicu za plaćanje porudžbine. Cene se čitaju iz sačuvanih
     * stavki porudžbine, koje su prepisane iz baze, a ne iz zahteva kupca.
     *
     * @throws ApiErrorException
     */
    public function createSession(Order $order): Session
    {
        $frontendUrl = rtrim(config('store.frontend_url'), '/');

        return $this->stripe->checkout->sessions->create([
            'mode' => 'payment',
            // Samo kartica: kod nje se odmah zna da li je plaćanje uspelo.
            'allowed_payment_method_types' => ['card'],
            'line_items' => $order->items->map(fn (OrderItem $item) => [
                'quantity' => $item->quantity,
                'price_data' => [
                    'currency' => $order->currency,
                    'unit_amount' => $item->unit_price, // centi
                    'product_data' => ['name' => $item->product_name],
                ],
            ])->all(),
            // Veza između Stripe sesije i naše porudžbine (vidi se i u Stripe dashboard-u).
            'client_reference_id' => (string) $order->id,
            'metadata' => ['order_id' => (string) $order->id],
            'customer_email' => $order->user->email,
            // Stripe sam zamenjuje {CHECKOUT_SESSION_ID} pravim ID-jem sesije.
            'success_url' => $frontendUrl.'/checkout/success?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $frontendUrl.'/cart',
        ]);
    }

    /**
     * Preuzima sesiju sa Stripe-a. Njen payment_status kaže da li je zaista plaćeno.
     *
     * @throws ApiErrorException
     */
    public function retrieveSession(string $sessionId): Session
    {
        return $this->stripe->checkout->sessions->retrieve($sessionId);
    }

    /**
     * Vraća kupcu ceo iznos porudžbine. Ako se završi bez izuzetka, novac je vraćen.
     *
     * @throws ApiErrorException
     */
    public function refund(Order $order): void
    {
        try {
            $refund = $this->stripe->refunds->create([
                'payment_intent' => $order->stripe_payment_intent_id,
                'metadata' => ['order_id' => (string) $order->id],
            ]);
        } catch (ApiErrorException $exception) {
            // Novac je već vraćen: iz Stripe dashboard-a, duplim klikom, ili je prošli put
            // posle refunda pukao upis u bazu. Porudžbinu tada samo treba uskladiti.
            if ($exception->getStripeCode() === ErrorObject::CODE_CHARGE_ALREADY_REFUNDED) {
                return;
            }

            throw $exception;
        }

        if (in_array($refund->status, [Refund::STATUS_FAILED, Refund::STATUS_CANCELED], true)) {
            throw new UnknownApiErrorException("Stripe refund {$refund->id} nije uspeo (status: {$refund->status}).");
        }
    }
}
