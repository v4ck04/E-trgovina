<?php

namespace Tests\Feature\Api;

use App\Actions\MarkOrderAsPaid;
use App\Events\OrderPaid;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'webhook-kljuc-za-test';

    private const SESSION_ID = 'cs_test_123';

    private Product $product;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.stripe.webhook_secret' => self::SECRET]);
        Event::fake([OrderPaid::class]);

        $this->product = Product::factory()->create(['stock' => 10]);
        $this->order = Order::factory()->create(['stripe_session_id' => self::SESSION_ID]);
        OrderItem::factory()->for($this->order)->forProduct($this->product)->create(['quantity' => 3]);
    }

    public function test_completed_session_marks_order_as_paid(): void
    {
        $this->sendEvent()->assertOk();

        $order = $this->order->fresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame('pi_test_123', $order->stripe_payment_intent_id);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(7, $this->product->fresh()->stock);
        $this->assertDatabaseHas('stripe_events', [
            'stripe_event_id' => 'evt_test_1',
            'type' => 'checkout.session.completed',
        ]);
        Event::assertDispatchedTimes(OrderPaid::class, 1);
    }

    public function test_same_event_sent_twice_is_processed_once(): void
    {
        // Akcija je i sama idempotentna, pa se ovde broji da li je uopšte pozvana drugi put.
        $this->mock(MarkOrderAsPaid::class)->shouldReceive('handle')->once()->andReturn($this->order);

        $this->sendEvent()->assertOk();
        $this->sendEvent()->assertOk();

        $this->assertDatabaseCount('stripe_events', 1);
    }

    public function test_different_events_for_same_order_decrease_stock_once(): void
    {
        $this->sendEvent(['id' => 'evt_test_1'])->assertOk();
        $this->sendEvent(['id' => 'evt_test_2'])->assertOk();

        $this->assertSame(7, $this->product->fresh()->stock);
        Event::assertDispatchedTimes(OrderPaid::class, 1);
    }

    public function test_wrong_signature_is_rejected(): void
    {
        $this->sendEvent(secret: 'pogresan-kljuc')->assertBadRequest();

        $this->assertNothingProcessed();
    }

    public function test_missing_signature_is_rejected(): void
    {
        $this->postJson('/api/webhooks/stripe', $this->event())->assertBadRequest();

        $this->assertNothingProcessed();
    }

    public function test_changed_body_is_rejected(): void
    {
        $original = json_encode($this->event());
        $changed = str_replace(self::SESSION_ID, 'cs_test_tudja', $original);

        $this->sendRaw($changed, $this->signature($original, self::SECRET))->assertBadRequest();

        $this->assertNothingProcessed();
    }

    public function test_old_signature_is_rejected(): void
    {
        // Presretnut zahtev ne može da se pošalje ponovo kasnije (Stripe dozvoljava 5 minuta).
        $payload = json_encode($this->event());

        $this->sendRaw($payload, $this->signature($payload, self::SECRET, time() - 600))->assertBadRequest();

        $this->assertNothingProcessed();
    }

    public function test_signed_request_with_invalid_json_is_rejected(): void
    {
        $this->sendRaw('nije json', $this->signature('nije json', self::SECRET))->assertBadRequest();
    }

    public function test_webhook_without_configured_secret_rejects_everything(): void
    {
        config(['services.stripe.webhook_secret' => '']);

        // Potpis napravljen praznim ključem bi inače bio "ispravan".
        $this->sendEvent(secret: '')->assertServiceUnavailable();

        $this->assertNothingProcessed();
    }

    public function test_unpaid_session_changes_nothing(): void
    {
        $this->sendEvent(session: ['payment_status' => 'unpaid'])->assertOk();

        $this->assertSame(Order::STATUS_PENDING, $this->order->fresh()->status);
        Event::assertNotDispatched(OrderPaid::class);
    }

    public function test_other_event_types_are_ignored(): void
    {
        $this->sendEvent(['type' => 'checkout.session.expired'])->assertOk();

        $this->assertSame(Order::STATUS_PENDING, $this->order->fresh()->status);
    }

    public function test_unknown_session_returns_ok(): void
    {
        $this->sendEvent(session: ['id' => 'cs_test_nepoznata'])->assertOk();

        $this->assertSame(Order::STATUS_PENDING, $this->order->fresh()->status);
    }

    public function test_failed_processing_can_be_retried(): void
    {
        $this->mock(MarkOrderAsPaid::class)->shouldReceive('handle')->once()->andThrow(new RuntimeException('baza'));
        $this->sendEvent()->assertInternalServerError();
        $this->assertDatabaseCount('stripe_events', 0);

        // Stripe ponovo šalje isti događaj, ovog puta obrada uspeva.
        $this->app->forgetInstance(MarkOrderAsPaid::class);
        $this->sendEvent()->assertOk();
        $this->assertSame(Order::STATUS_PAID, $this->order->fresh()->status);
    }

    private function assertNothingProcessed(): void
    {
        $this->assertSame(Order::STATUS_PENDING, $this->order->fresh()->status);
        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertDatabaseCount('stripe_events', 0);
    }

    /**
     * @param  array<string, mixed>  $event
     * @param  array<string, mixed>  $session
     */
    private function sendEvent(array $event = [], array $session = [], string $secret = self::SECRET): TestResponse
    {
        $payload = json_encode($this->event($event, $session));

        return $this->sendRaw($payload, $this->signature($payload, $secret));
    }

    private function sendRaw(string $payload, string $signature): TestResponse
    {
        return $this->call('POST', '/api/webhooks/stripe', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $signature,
        ], content: $payload);
    }

    /** Isti postupak kojim Stripe potpisuje zahtev. */
    private function signature(string $payload, string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();

        return "t={$timestamp},v1=".hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
    }

    /**
     * @param  array<string, mixed>  $event
     * @param  array<string, mixed>  $session
     * @return array<string, mixed>
     */
    private function event(array $event = [], array $session = []): array
    {
        return [
            'id' => 'evt_test_1',
            'object' => 'event',
            'type' => 'checkout.session.completed',
            'data' => ['object' => [
                'id' => self::SESSION_ID,
                'object' => 'checkout.session',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_test_123',
                ...$session,
            ]],
            ...$event,
        ];
    }
}
