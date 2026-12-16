<?php

namespace Tests\Feature\Api;

use App\Events\OrderPaid;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\StripeCheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiConnectionException;
use Tests\TestCase;

class VerifyCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private const SESSION_ID = 'cs_test_123';

    private User $customer;

    private Product $product;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([OrderPaid::class]);

        $this->customer = User::factory()->create();
        $this->product = Product::factory()->create(['stock' => 10]);
        $this->order = Order::factory()->for($this->customer)->create([
            'stripe_session_id' => self::SESSION_ID,
        ]);
        OrderItem::factory()->for($this->order)->forProduct($this->product)->create(['quantity' => 3]);
    }

    public function test_guest_cannot_verify_payment(): void
    {
        $this->mockStripeNotCalled();

        $this->getJson('/api/checkout/verify?session_id='.self::SESSION_ID)->assertUnauthorized();
    }

    public function test_paid_session_marks_order_as_paid_and_decreases_stock(): void
    {
        $this->mockStripeSession(Session::PAYMENT_STATUS_PAID);

        $this->verify($this->customer)
            ->assertOk()
            ->assertJsonPath('data.id', $this->order->id)
            ->assertJsonPath('data.status', Order::STATUS_PAID)
            ->assertJsonCount(1, 'data.items');

        $order = $this->order->fresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame('pi_test_123', $order->stripe_payment_intent_id);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(7, $this->product->fresh()->stock);
        Event::assertDispatchedTimes(OrderPaid::class, 1);
    }

    #[DataProvider('notPaidStatuses')]
    public function test_session_that_is_not_paid_changes_nothing(string $paymentStatus): void
    {
        $this->mockStripeSession($paymentStatus);

        $this->verify($this->customer)
            ->assertOk()
            ->assertJsonPath('data.status', Order::STATUS_PENDING)
            ->assertJsonPath('data.paid_at', null);

        $this->assertSame(Order::STATUS_PENDING, $this->order->fresh()->status);
        $this->assertSame(10, $this->product->fresh()->stock);
        Event::assertNotDispatched(OrderPaid::class);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function notPaidStatuses(): array
    {
        return [
            'nije plaćeno' => [Session::PAYMENT_STATUS_UNPAID],
            'naplata nije ni potrebna' => [Session::PAYMENT_STATUS_NO_PAYMENT_REQUIRED],
        ];
    }

    public function test_verifying_twice_decreases_stock_once(): void
    {
        $this->mockStripeSession(Session::PAYMENT_STATUS_PAID);

        $this->verify($this->customer)->assertOk();
        $this->verify($this->customer)->assertOk()->assertJsonPath('data.status', Order::STATUS_PAID);

        $this->assertSame(7, $this->product->fresh()->stock);
        Event::assertDispatchedTimes(OrderPaid::class, 1);
    }

    public function test_customer_cannot_verify_someone_elses_order(): void
    {
        $this->mockStripeNotCalled();

        $this->verify(User::factory()->create())
            ->assertNotFound()
            ->assertJsonPath('message', 'Porudžbina nije pronađena.');

        $this->assertSame(Order::STATUS_PENDING, $this->order->fresh()->status);
    }

    public function test_unknown_session_returns_404(): void
    {
        $this->mockStripeNotCalled();

        $this->verify($this->customer, 'cs_test_ne_postoji')->assertNotFound();
    }

    public function test_session_id_is_required(): void
    {
        $this->mockStripeNotCalled();

        // Porudžbina bez sesije ne sme da bude pronađena kada session_id nedostaje.
        Order::factory()->for($this->customer)->create(['stripe_session_id' => null]);

        $this->verify($this->customer, '')->assertUnprocessable()->assertJsonValidationErrors('session_id');
    }

    public function test_stripe_error_returns_502_and_order_stays_pending(): void
    {
        $this->mock(StripeCheckoutService::class)
            ->shouldReceive('retrieveSession')
            ->once()
            ->andThrow(new ApiConnectionException('Stripe ne odgovara'));

        $this->verify($this->customer)->assertStatus(502)->assertJsonStructure(['message']);

        // Za razliku od neuspelog pravljenja sesije, ovde je kupac možda već platio.
        $this->assertSame(Order::STATUS_PENDING, $this->order->fresh()->status);
    }

    private function verify(User $user, string $sessionId = self::SESSION_ID): TestResponse
    {
        return $this->actingAs($user)->getJson('/api/checkout/verify?session_id='.$sessionId);
    }

    private function mockStripeSession(string $paymentStatus): void
    {
        $this->mock(StripeCheckoutService::class)
            ->shouldReceive('retrieveSession')
            ->with(self::SESSION_ID)
            ->atLeast()->once()
            ->andReturn(Session::constructFrom([
                'id' => self::SESSION_ID,
                'payment_status' => $paymentStatus,
                'payment_intent' => 'pi_test_123',
            ]));
    }

    private function mockStripeNotCalled(): void
    {
        $this->mock(StripeCheckoutService::class)->shouldNotReceive('retrieveSession');
    }
}
