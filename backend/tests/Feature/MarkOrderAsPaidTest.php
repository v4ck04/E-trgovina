<?php

namespace Tests\Feature;

use App\Actions\MarkOrderAsPaid;
use App\Events\OrderPaid;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MarkOrderAsPaidTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([OrderPaid::class]);
    }

    public function test_marks_order_as_paid_and_decreases_stock(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->orderFor($product, 3);

        $result = $this->markAsPaid($order);

        $this->assertSame(Order::STATUS_PAID, $result->status);
        $this->assertSame('pi_test_123', $result->stripe_payment_intent_id);
        $this->assertNotNull($result->paid_at);
        $this->assertSame(7, $product->fresh()->stock);
        Event::assertDispatched(OrderPaid::class, fn (OrderPaid $event) => $event->order->is($order));
    }

    public function test_second_call_does_nothing(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->orderFor($product, 3);
        // Zastarela kopija: kao da su verify i webhook učitali porudžbinu u isto vreme.
        $staleCopy = Order::find($order->id);

        $this->markAsPaid($order);
        $this->markAsPaid($staleCopy, 'pi_test_drugi');

        $this->assertSame(7, $product->fresh()->stock);
        $this->assertSame('pi_test_123', $order->fresh()->stripe_payment_intent_id);
        Event::assertDispatchedTimes(OrderPaid::class, 1);
    }

    #[DataProvider('processedStatuses')]
    public function test_already_processed_order_keeps_its_status(string $status): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->orderFor($product, 3, $status);

        $this->markAsPaid($order);

        $this->assertSame($status, $order->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock);
        Event::assertNotDispatched(OrderPaid::class);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function processedStatuses(): array
    {
        return [
            'plaćena' => [Order::STATUS_PAID],
            'poslata' => [Order::STATUS_SHIPPED],
            'vraćen novac' => [Order::STATUS_REFUNDED],
        ];
    }

    public function test_cancelled_order_becomes_paid_if_stripe_charged_it(): void
    {
        $order = $this->orderFor(Product::factory()->create(['stock' => 10]), 1, Order::STATUS_CANCELLED);

        $this->assertSame(Order::STATUS_PAID, $this->markAsPaid($order)->status);
    }

    public function test_stock_never_goes_below_zero(): void
    {
        $product = Product::factory()->create(['stock' => 1]);
        $order = $this->orderFor($product, 2);

        $this->assertSame(Order::STATUS_PAID, $this->markAsPaid($order)->status);
        $this->assertSame(0, $product->fresh()->stock);
    }

    public function test_order_with_deleted_product_can_be_paid(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        $order = $this->orderFor($product, 1);
        $product->delete();

        $this->assertSame(Order::STATUS_PAID, $this->markAsPaid($order)->status);
    }

    private function markAsPaid(Order $order, string $paymentIntentId = 'pi_test_123'): Order
    {
        return app(MarkOrderAsPaid::class)->handle($order, $paymentIntentId);
    }

    private function orderFor(Product $product, int $quantity, string $status = Order::STATUS_PENDING): Order
    {
        $order = Order::factory()->withStripeSession()->create(['status' => $status]);
        OrderItem::factory()->for($order)->forProduct($product)->create(['quantity' => $quantity]);

        return $order;
    }
}
