<?php

namespace Tests\Feature\Api;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\StripeCheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiConnectionException;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create();
    }

    public function test_guest_cannot_checkout(): void
    {
        $this->postJson('/api/checkout', ['items' => [['product_id' => 1, 'quantity' => 1]]])
            ->assertUnauthorized();
    }

    public function test_checkout_creates_pending_order_with_prices_from_database(): void
    {
        $this->mockStripeSession();
        $shirt = Product::factory()->create(['name' => 'Majica', 'price' => 1499, 'stock' => 10]);
        $mug = Product::factory()->create(['name' => 'Šolja', 'price' => 899, 'stock' => 5]);

        $this->checkout([
            // Kupac pokušava sam da odredi cenu: mora da se ignoriše.
            ['product_id' => $shirt->id, 'quantity' => 2, 'price' => 1, 'unit_price' => 1],
            ['product_id' => $mug->id, 'quantity' => 1],
        ])->assertOk()->assertExactJson(['url' => 'https://checkout.stripe.com/c/pay/cs_test_123']);

        $order = Order::with('items')->sole();
        $this->assertSame($this->customer->id, $order->user_id);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame(3897, $order->total);
        $this->assertSame('eur', $order->currency);
        $this->assertSame('cs_test_123', $order->stripe_session_id);
        $this->assertNull($order->paid_at);

        $this->assertCount(2, $order->items);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $shirt->id,
            'product_name' => 'Majica',
            'unit_price' => 1499,
            'quantity' => 2,
            'subtotal' => 2998,
        ]);

        // Stanje se smanjuje tek posle uplate.
        $this->assertSame(10, $shirt->fresh()->stock);
    }

    public function test_checkout_rejects_inactive_product(): void
    {
        $this->mockStripeNotCalled();
        $product = Product::factory()->inactive()->create(['name' => 'Majica', 'stock' => 10]);

        $this->checkout([['product_id' => $product->id, 'quantity' => 1]])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Proizvod „Majica” više nije u prodaji.');

        $this->assertDatabaseEmpty('orders');
    }

    public function test_checkout_rejects_quantity_larger_than_stock(): void
    {
        $this->mockStripeNotCalled();
        $available = Product::factory()->create(['stock' => 5]);
        $product = Product::factory()->create(['name' => 'Majica', 'stock' => 2]);

        $this->checkout([
            ['product_id' => $available->id, 'quantity' => 1],
            ['product_id' => $product->id, 'quantity' => 3],
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Proizvoda „Majica” nema dovoljno na stanju (dostupno: 2).');

        $this->assertDatabaseEmpty('orders');
        $this->assertDatabaseEmpty('order_items');
    }

    public function test_customer_can_buy_all_remaining_stock(): void
    {
        $this->mockStripeSession();
        $product = Product::factory()->create(['stock' => 2]);

        $this->checkout([['product_id' => $product->id, 'quantity' => 2]])->assertOk();
    }

    public function test_checkout_rejects_missing_product(): void
    {
        $this->mockStripeNotCalled();

        $this->checkout([['product_id' => 999, 'quantity' => 1]])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Jedan od proizvoda iz korpe više ne postoji.');
    }

    public function test_checkout_rejects_total_larger_than_stripe_limit(): void
    {
        $this->mockStripeNotCalled();
        $product = Product::factory()->create(['price' => 99_999_999, 'stock' => 1000]);

        $this->checkout([['product_id' => $product->id, 'quantity' => 1000]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertDatabaseEmpty('orders');
    }

    /**
     * @param  array<mixed>  $items
     */
    #[DataProvider('invalidItems')]
    public function test_checkout_validates_items(array $items, string $errorKey): void
    {
        $this->mockStripeNotCalled();

        $this->checkout($items)->assertUnprocessable()->assertJsonValidationErrors($errorKey);
    }

    /**
     * @return array<string, array{array<mixed>, string}>
     */
    public static function invalidItems(): array
    {
        return [
            'prazna korpa' => [[], 'items'],
            'količina nula' => [[['product_id' => 1, 'quantity' => 0]], 'items.0.quantity'],
            'negativna količina' => [[['product_id' => 1, 'quantity' => -2]], 'items.0.quantity'],
            'bez količine' => [[['product_id' => 1]], 'items.0.quantity'],
            'bez proizvoda' => [[['quantity' => 1]], 'items.0.product_id'],
            'isti proizvod dva puta' => [
                [['product_id' => 1, 'quantity' => 1], ['product_id' => 1, 'quantity' => 1]],
                'items.0.product_id',
            ],
        ];
    }

    public function test_stripe_error_returns_502_and_cancels_order(): void
    {
        $this->mock(StripeCheckoutService::class)
            ->shouldReceive('createSession')
            ->once()
            ->andThrow(new ApiConnectionException('Stripe ne odgovara'));
        $product = Product::factory()->create(['stock' => 5]);

        $this->checkout([['product_id' => $product->id, 'quantity' => 1]])
            ->assertStatus(502)
            ->assertExactJson(['message' => 'Plaćanje trenutno nije dostupno. Pokušajte ponovo kasnije.']);

        $this->assertSame(Order::STATUS_CANCELLED, Order::sole()->status);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_missing_stripe_key_returns_502(): void
    {
        config(['services.stripe.secret' => '']);
        $product = Product::factory()->create(['stock' => 5]);

        $this->checkout([['product_id' => $product->id, 'quantity' => 1]])->assertStatus(502);
    }

    /**
     * @param  array<mixed>  $items
     */
    private function checkout(array $items): TestResponse
    {
        return $this->actingAs($this->customer)->postJson('/api/checkout', ['items' => $items]);
    }

    private function mockStripeSession(): void
    {
        $this->mock(StripeCheckoutService::class)
            ->shouldReceive('createSession')
            ->once()
            ->andReturn(Session::constructFrom([
                'id' => 'cs_test_123',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_123',
            ]));
    }

    private function mockStripeNotCalled(): void
    {
        $this->mock(StripeCheckoutService::class)->shouldNotReceive('createSession');
    }
}
