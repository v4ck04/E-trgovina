<?php

namespace App\Http\Controllers\Api;

use App\Actions\CreateOrder;
use App\Actions\MarkOrderAsPaid;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\VerifyCheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\StripeCheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;

class CheckoutController extends Controller
{
    /**
     * Pravi porudžbinu i vraća adresu Stripe stranice na koju frontend šalje kupca.
     */
    public function store(CheckoutRequest $request, CreateOrder $createOrder, StripeCheckoutService $stripe): JsonResponse
    {
        $order = $createOrder->handle($request->user(), $request->validated('items'));

        try {
            $session = $stripe->createSession($order);
        } catch (ApiErrorException $exception) {
            report($exception); // detalji idu u log, kupac dobija samo opštu poruku

            // Kupac nije ni dobio stranicu za plaćanje, pa porudžbina ne čeka uplatu.
            $order->update(['status' => Order::STATUS_CANCELLED]);

            return response()->json(
                ['message' => 'Plaćanje trenutno nije dostupno. Pokušajte ponovo kasnije.'],
                Response::HTTP_BAD_GATEWAY,
            );
        }

        $order->update(['stripe_session_id' => $session->id]);

        return response()->json(['url' => $session->url]);
    }

    /**
     * Proverava kod Stripe-a da li je porudžbina plaćena i vraća njeno trenutno stanje.
     *
     * Frontend šalje samo ID sesije. O tome da li je plaćeno odlučuje isključivo Stripe.
     */
    public function verify(
        VerifyCheckoutRequest $request,
        StripeCheckoutService $stripe,
        MarkOrderAsPaid $markOrderAsPaid,
    ): OrderResource|JsonResponse {
        $sessionId = $request->validated('session_id');

        // Traži se samo među porudžbinama prijavljenog kupca, pa je tuđa sesija isto što i nepostojeća.
        $order = Order::where('stripe_session_id', $sessionId)
            ->where('user_id', $request->user()->id)
            ->first();
        abort_unless($order !== null, Response::HTTP_NOT_FOUND, 'Porudžbina nije pronađena.');

        try {
            $session = $stripe->retrieveSession($sessionId);
        } catch (ApiErrorException $exception) {
            report($exception);

            // Status se ne menja: kupac je možda platio, samo to trenutno ne možemo da proverimo.
            return response()->json(
                ['message' => 'Provera plaćanja trenutno nije dostupna. Pokušajte ponovo za koji trenutak.'],
                Response::HTTP_BAD_GATEWAY,
            );
        }

        if ($session->payment_status === Session::PAYMENT_STATUS_PAID) {
            $order = $markOrderAsPaid->handle($order, $session->payment_intent);
        }

        return new OrderResource($order->load('items'));
    }
}
