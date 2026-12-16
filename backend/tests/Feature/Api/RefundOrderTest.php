<?php

namespace Tests\Feature\Api;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\StripeCheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Stripe\Exception\ApiConnectionException;
use Tests\TestCase;

class RefundOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->product = Product::factory()->create(['stock' => 7]);
    }

    public function test_guest_and_customer_cannot_refund(): void
    {
        $this->mockStripeNotCalled();
        $order = $this->order(Order::STATUS_PAID);

        $this->postJson("/api/admin/orders/{$order->id}/refund")->assertUnauthorized();
        $this->actingAs($order->user)->postJson("/api/admin/orders/{$order->id}/refund")->assertForbidden();

        $this->assertUnchanged($order, Order::STATUS_PAID);
    }

    #[DataProvider('refundableStatuses')]
    public function test_refund_changes_status_and_restores_stock(string $status): void
    {
        $order = $this->order($status);
        $this->mock(StripeCheckoutService::class)
            ->shouldReceive('refund')->once()
            ->withArgs(fn (Order $refunded) => $refunded->is($order));

        $this->refund($order)
            ->assertOk()
            ->assertJsonPath('data.status', Order::STATUS_REFUNDED)
            ->assertJsonPath('data.user.id', $order->user_id)
            ->assertJsonCount(1, 'data.items');

        $this->assertSame(Order::STATUS_REFUNDED, $order->fresh()->status);
        $this->assertSame(10, $this->product->fresh()->stock);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function refundableStatuses(): array
    {
        return [
            'plaćena' => [Order::STATUS_PAID],
            'poslata' => [Order::STATUS_SHIPPED],
        ];
    }

    #[DataProvider('notRefundableStatuses')]
    public function test_order_without_payment_cannot_be_refunded(string $status): void
    {
        $this->mockStripeNotCalled();
        $order = $this->order($status);

        $this->refund($order)->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->assertUnchanged($order, $status);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function notRefundableStatuses(): array
    {
        return [
            'čeka uplatu' => [Order::STATUS_PENDING],
            'otkazana' => [Order::STATUS_CANCELLED],
            'novac je već vraćen' => [Order::STATUS_REFUNDED],
        ];
    }

    public function test_paid_order_without_payment_intent_is_rejected(): void
    {
        $this->mockStripeNotCalled();
        $order = $this->order(Order::STATUS_PAID);
        $order->update(['stripe_payment_intent_id' => null]);

        $this->refund($order)->assertUnprocessable();

        $this->assertUnchanged($order, Order::STATUS_PAID);
    }

    public function test_stripe_error_returns_502_and_changes_nothing(): void
    {
        $this->mock(StripeCheckoutService::class)
            ->shouldReceive('refund')->once()
            ->andThrow(new ApiConnectionException('tajni detalji'));
        $order = $this->order(Order::STATUS_PAID);

        $this->refund($order)->assertStatus(502)->assertDontSee('tajni detalji');

        $this->assertUnchanged($order, Order::STATUS_PAID);
    }

    public function test_stock_is_restored_once_when_two_refunds_overlap(): void
    {
        $order = $this->order(Order::STATUS_PAID);
        // Drugi zahtev je završen dok je prvi čekao odgovor Stripe-a.
        $this->mock(StripeCheckoutService::class)
            ->shouldReceive('refund')->once()
            ->andReturnUsing(function () use ($order) {
                Order::whereKey($order->id)->update(['status' => Order::STATUS_REFUNDED]);
                $this->product->increment('stock', 3);
            });

        $this->refund($order)->assertOk()->assertJsonPath('data.status', Order::STATUS_REFUNDED);

        $this->assertSame(10, $this->product->fresh()->stock);
    }

    public function test_order_with_deleted_product_can_be_refunded(): void
    {
        $this->mock(StripeCheckoutService::class)->shouldReceive('refund')->once();
        $order = $this->order(Order::STATUS_PAID);
        $this->product->delete();

        $this->refund($order)->assertOk()->assertJsonPath('data.status', Order::STATUS_REFUNDED);
    }

    private function refund(Order $order): TestResponse
    {
        return $this->actingAs($this->admin)->postJson("/api/admin/orders/{$order->id}/refund");
    }

    private function order(string $status): Order
    {
        $order = Order::factory()->paid()->create(['status' => $status]);
        OrderItem::factory()->for($order)->forProduct($this->product)->create(['quantity' => 3]);

        return $order;
    }

    private function assertUnchanged(Order $order, string $status): void
    {
        $this->assertSame($status, $order->fresh()->status);
        $this->assertSame(7, $this->product->fresh()->stock);
    }

    private function mockStripeNotCalled(): void
    {
        $this->mock(StripeCheckoutService::class)->shouldNotReceive('refund');
    }
}
