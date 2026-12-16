<?php

namespace App\Http\Controllers\Api;

use App\Actions\CreateOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Services\StripeCheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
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
}
