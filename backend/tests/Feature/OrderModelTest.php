<?php

namespace Tests\Feature;

use App\Events\OrderPaid;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class OrderModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_order_is_pending_by_default(): void
    {
        $order = Order::create([
            'user_id' => User::factory()->create()->id,
            'total' => 1999,
            'currency' => 'eur',
        ]);

        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
        $this->assertFalse($order->isPaid());
    }

    public function test_order_belongs_to_user_and_has_items(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->for($user)->create();
        OrderItem::factory()->count(2)->for($order)->create();

        $this->assertTrue($order->user->is($user));
        $this->assertCount(2, $order->items);
        $this->assertTrue($order->items->first()->order->is($order));
    }

    public function test_item_keeps_name_and_price_when_product_is_deleted(): void
    {
        $product = Product::factory()->create(['name' => 'Pamučna majica', 'price' => 1499]);
        $item = OrderItem::factory()->forProduct($product)->create(['quantity' => 2]);

        $product->delete();
        $item->refresh();

        $this->assertNull($item->product_id);
        $this->assertSame('Pamučna majica', $item->product_name);
        $this->assertSame(1499, $item->unit_price);
        $this->assertSame(2998, $item->subtotal);
    }

    public function test_deleting_order_deletes_its_items(): void
    {
        $order = Order::factory()->create();
        OrderItem::factory()->count(2)->for($order)->create();

        $order->delete();

        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_user_with_orders_cannot_be_deleted(): void
    {
        $order = Order::factory()->create();

        $this->expectException(QueryException::class);

        $order->user->delete();
    }

    public function test_stripe_session_id_is_unique(): void
    {
        Order::factory()->create(['stripe_session_id' => 'cs_test_isti']);

        $this->expectException(UniqueConstraintViolationException::class);

        Order::factory()->create(['stripe_session_id' => 'cs_test_isti']);
    }

    public function test_order_resource_returns_amounts_in_cents_and_hides_stripe_ids(): void
    {
        $order = Order::factory()->paid()->create(['total' => 3497]);
        OrderItem::factory()->for($order)->create([
            'product_name' => 'Patike',
            'unit_price' => 1999,
            'quantity' => 1,
        ]);
        OrderItem::factory()->for($order)->create([
            'product_name' => 'Čarape',
            'unit_price' => 749,
            'quantity' => 2,
        ]);

        $data = (new OrderResource($order->load('items')))->resolve();

        $this->assertSame($order->id, $data['id']);
        $this->assertSame(Order::STATUS_PAID, $data['status']);
        $this->assertSame(3497, $data['total']);
        $this->assertNotNull($data['paid_at']);
        $this->assertCount(2, $data['items']);

        $items = collect($data['items'])->keyBy('product_name');
        $this->assertSame(1999, $items['Patike']['subtotal']);
        $this->assertSame(1498, $items['Čarape']['subtotal']);

        $this->assertArrayNotHasKey('stripe_session_id', $data);
        $this->assertArrayNotHasKey('stripe_payment_intent_id', $data);
        // Kupac nije učitan, pa ga nema u odgovoru (nema dodatnog upita).
        $this->assertArrayNotHasKey('user', $data);
    }

    public function test_order_paid_event_carries_the_order(): void
    {
        Event::fake([OrderPaid::class]);
        $order = Order::factory()->paid()->create();

        OrderPaid::dispatch($order);

        Event::assertDispatched(OrderPaid::class, fn (OrderPaid $event) => $event->order->is($order));
        $this->assertInstanceOf(ShouldDispatchAfterCommit::class, new OrderPaid($order));
    }

    public function test_order_paid_listeners_do_not_run_when_transaction_is_rolled_back(): void
    {
        $order = Order::factory()->paid()->create();
        $listenerCalls = 0;
        Event::listen(OrderPaid::class, function () use (&$listenerCalls) {
            $listenerCalls++;
        });

        try {
            DB::transaction(function () use ($order) {
                OrderPaid::dispatch($order);

                throw new RuntimeException('Simulirana greška posle slanja eventa');
            });
        } catch (RuntimeException) {
            // očekivano
        }

        $this->assertSame(0, $listenerCalls);

        DB::transaction(fn () => OrderPaid::dispatch($order));

        $this->assertSame(1, $listenerCalls);
    }
}
