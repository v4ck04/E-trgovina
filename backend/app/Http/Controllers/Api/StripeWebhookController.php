<?php

namespace App\Http\Controllers\Api;

use App\Actions\MarkOrderAsPaid;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

/**
 * Prima obaveštenja koja šalje Stripe. Porudžbina tako postaje plaćena i kada
 * kupac zatvori tab pre povratka na sajt.
 *
 * Ruta je javna, pa je potpis jedini dokaz da zahtev zaista dolazi od Stripe-a.
 */
class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, MarkOrderAsPaid $markOrderAsPaid): JsonResponse
    {
        $secret = config('services.stripe.webhook_secret');

        // Sa praznim ključem bi svako mogao sam da napravi ispravan potpis.
        if (blank($secret)) {
            Log::error('Stripe webhook je odbijen: STRIPE_WEBHOOK_SECRET nije podešen.');

            return response()->json(['message' => 'Webhook nije podešen.'], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        try {
            // Potpis se računa nad sirovim telom zahteva, zato getContent(), a ne $request->all().
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secret,
            );
        } catch (UnexpectedValueException|SignatureVerificationException) {
            return response()->json(['message' => 'Neispravan Stripe potpis.'], Response::HTTP_BAD_REQUEST);
        }

        // Upis događaja i njegova obrada su jedna celina: ako obrada pukne, poništava se
        // i upis, Stripe dobija grešku 500 i kasnije ponovo šalje isti događaj.
        DB::transaction(function () use ($event, $markOrderAsPaid) {
            if ($this->isFirstDelivery($event)) {
                $this->process($event, $markOrderAsPaid);
            }
        });

        return response()->json(['received' => true]);
    }

    private function isFirstDelivery(Event $event): bool
    {
        // Vraća broj upisanih redova: 0 znači da događaj sa tim ID-jem već postoji.
        return DB::table('stripe_events')->insertOrIgnore([
            'stripe_event_id' => $event->id,
            'type' => $event->type,
            'processed_at' => now(),
        ]) === 1;
    }

    private function process(Event $event, MarkOrderAsPaid $markOrderAsPaid): void
    {
        if ($event->type !== Event::CHECKOUT_SESSION_COMPLETED) {
            return;
        }

        /** @var Session $session */
        $session = $event->data->object;

        if ($session->payment_status !== Session::PAYMENT_STATUS_PAID) {
            return;
        }

        $order = Order::where('stripe_session_id', $session->id)->first();

        if (! $order) {
            // Npr. `stripe trigger` ili druga aplikacija na istom nalogu. Ponovno slanje ne bi pomoglo.
            Log::warning('Stripe je javio uplatu za nepoznatu sesiju.', ['stripe_event_id' => $event->id]);

            return;
        }

        $markOrderAsPaid->handle($order, $session->payment_intent);
    }
}
