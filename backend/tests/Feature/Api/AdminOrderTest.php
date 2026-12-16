<?php

namespace Tests\Feature\Api;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_guest_cannot_access_admin_orders(): void
    {
        $order = Order::factory()->paid()->create();

        $this->getJson('/api/admin/orders')->assertUnauthorized();
        $this->getJson("/api/admin/orders/{$order->id}")->assertUnauthorized();
        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'shipped'])->assertUnauthorized();
    }

    public function test_customer_cannot_access_admin_orders(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->paid()->create();

        $this->actingAs($customer);

        $this->getJson('/api/admin/orders')->assertForbidden();
        $this->getJson("/api/admin/orders/{$order->id}")->assertForbidden();
        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'shipped'])->assertForbidden();
        $this->assertSame(Order::STATUS_PAID, $order->refresh()->status);
    }

    public function test_admin_sees_all_orders_newest_first(): void
    {
        $customer = User::factory()->create(['email' => 'ana@example.com']);
        $older = Order::factory()->for($customer)->paid()->create(['created_at' => now()->subDay()]);
        $newer = Order::factory()->create();
        OrderItem::factory()->count(2)->for($older)->create();

        $this->actingAs($this->admin)
            ->getJson('/api/admin/orders')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('data.1.user.email', 'ana@example.com')
            ->assertJsonPath('data.1.items_count', 2)
            ->assertJsonMissingPath('data.1.stripe_session_id');
    }

    public function test_admin_filters_orders_by_status_and_customer_email(): void
    {
        $ana = User::factory()->create(['email' => 'ana@example.com']);
        $marko = User::factory()->create(['email' => 'marko@example.com']);
        $anaPaid = Order::factory()->for($ana)->paid()->create();
        Order::factory()->for($ana)->create();
        $markoPaid = Order::factory()->for($marko)->paid()->create();

        $this->actingAs($this->admin);

        $this->getJson('/api/admin/orders?status=paid')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $markoPaid->id);
        $this->getJson('/api/admin/orders?search=ana@')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/admin/orders?status=paid&search=ana@')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $anaPaid->id);
    }

    public function test_unknown_status_filter_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/admin/orders?status=nepostojeci')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_orders_are_paginated(): void
    {
        Order::factory()->count(21)->for(User::factory())->create();

        $this->actingAs($this->admin)
            ->getJson('/api/admin/orders?page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 21);
    }

    public function test_admin_sees_order_with_customer_and_items(): void
    {
        $customer = User::factory()->create(['email' => 'ana@example.com']);
        $order = Order::factory()->for($customer)->paid()->create();
        OrderItem::factory()->for($order)->create(['product_name' => 'Majica', 'unit_price' => 1499, 'quantity' => 2]);

        $this->actingAs($this->admin)
            ->getJson("/api/admin/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.user.email', 'ana@example.com')
            ->assertJsonPath('data.items.0.product_name', 'Majica')
            ->assertJsonPath('data.items.0.subtotal', 2998);

    }

    public function test_missing_order_returns_404(): void
    {
        $this->actingAs($this->admin);

        $this->getJson('/api/admin/orders/999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Porudžbina nije pronađena.');
        $this->patchJson('/api/admin/orders/999/status', ['status' => 'shipped'])->assertNotFound();
        $this->getJson('/api/admin/orders/abc')->assertNotFound();
    }

    public function test_admin_marks_paid_order_as_shipped(): void
    {
        $order = Order::factory()->paid()->create();

        $this->actingAs($this->admin)
            ->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'shipped'])
            ->assertOk()
            ->assertJsonPath('data.status', Order::STATUS_SHIPPED);

        $this->assertSame(Order::STATUS_SHIPPED, $order->refresh()->status);
    }

    #[DataProvider('statusesThatCannotBeShipped')]
    public function test_only_paid_order_can_be_shipped(string $status): void
    {
        $order = Order::factory()->create(['status' => $status]);

        $this->actingAs($this->admin)
            ->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'shipped'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertSame($status, $order->refresh()->status);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function statusesThatCannotBeShipped(): array
    {
        return [
            'čeka uplatu' => [Order::STATUS_PENDING],
            'već poslata' => [Order::STATUS_SHIPPED],
            'otkazana' => [Order::STATUS_CANCELLED],
            'novac vraćen' => [Order::STATUS_REFUNDED],
        ];
    }

    #[DataProvider('statusesAdminCannotSet')]
    public function test_admin_cannot_set_other_statuses(?string $status): void
    {
        $order = Order::factory()->create();

        $this->actingAs($this->admin)
            ->patchJson("/api/admin/orders/{$order->id}/status", ['status' => $status])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertSame(Order::STATUS_PENDING, $order->refresh()->status);
    }

    /**
     * @return array<string, array{string|null}>
     */
    public static function statusesAdminCannotSet(): array
    {
        return [
            'plaćeno bez provere kod Stripe-a' => [Order::STATUS_PAID],
            'refund bez vraćanja novca' => [Order::STATUS_REFUNDED],
            'nepoznat status' => ['nepostojeci'],
            'bez statusa' => [null],
        ];
    }
}
