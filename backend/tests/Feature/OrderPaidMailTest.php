<?php

namespace Tests\Feature;

use App\Actions\MarkOrderAsPaid;
use App\Events\OrderPaid;
use App\Listeners\SendOrderPaidMail;
use App\Mail\OrderPaidMail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderPaidMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_sends_one_mail_to_customer(): void
    {
        Mail::fake();
        $order = $this->order();

        OrderPaid::dispatch($order);

        Mail::assertSentCount(1);
        Mail::assertSent(
            OrderPaidMail::class,
            fn (OrderPaidMail $mail) => $mail->hasTo('ana@example.com') && $mail->order->is($order),
        );
    }

    public function test_mail_is_sent_once_when_payment_is_confirmed_twice(): void
    {
        Mail::fake();
        $order = $this->order(Order::STATUS_PENDING);

        // Kao kada stignu i verify i webhook.
        app(MarkOrderAsPaid::class)->handle($order, 'pi_test_123');
        app(MarkOrderAsPaid::class)->handle($order, 'pi_test_123');

        Mail::assertSentCount(1);
    }

    public function test_mail_is_queued_so_mail_server_error_cannot_break_payment(): void
    {
        Queue::fake();

        OrderPaid::dispatch($this->order());

        Queue::assertPushed(
            CallQueuedListener::class,
            fn (CallQueuedListener $job) => $job->class === SendOrderPaidMail::class,
        );
    }

    public function test_mail_contains_order_details(): void
    {
        config(['store.frontend_url' => 'http://localhost:5173/']);
        $order = $this->order();
        OrderItem::factory()->for($order)->create([
            'product_name' => 'Kabl | 2m',
            'unit_price' => 100000,
            'quantity' => 2,
        ]);

        $mail = new OrderPaidMail($order);

        $mail->assertHasSubject("Porudžbina #{$order->id} je plaćena");
        $mail->assertSeeInOrderInHtml(['Kabl | 2m', '2', '2.000,00 EUR', 'Ukupno plaćeno', '2.014,99 EUR']);
        $mail->assertSeeInHtml('http://localhost:5173/orders');
        $mail->assertSeeInText("#{$order->id}");
        $mail->assertDontSeeInHtml(config('app.url'));
    }

    public function test_product_name_cannot_inject_html(): void
    {
        $order = $this->order();
        OrderItem::factory()->for($order)->create(['product_name' => '<script>alert(1)</script>']);

        (new OrderPaidMail($order))->assertDontSeeInHtml('<script>alert(1)</script>', false);
    }

    private function order(string $status = Order::STATUS_PAID): Order
    {
        return Order::factory()
            ->for(User::factory()->create(['email' => 'ana@example.com']))
            ->create(['status' => $status, 'total' => 201499, 'currency' => 'eur']);
    }
}
