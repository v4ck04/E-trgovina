<?php

namespace Tests\Feature\Api;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create();
    }

    public function test_guest_cannot_access_orders(): void
    {
        $order = Order::factory()->create();

        $this->getJson('/api/orders')->assertUnauthorized();
        $this->getJson("/api/orders/{$order->id}")->assertUnauthorized();
    }

    public function test_customer_sees_only_own_orders_newest_first(): void
    {
        $older = Order::factory()->for($this->customer)->paid()->create([
            'total' => 2998,
            'created_at' => now()->subDay(),
        ]);
        $newer = Order::factory()->for($this->customer)->create();
        Order::factory()->create(); // tuđa porudžbina
        OrderItem::factory()->count(2)->for($older)->create();

        $this->actingAs($this->customer)
            ->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('data.1.status', Order::STATUS_PAID)
            ->assertJsonPath('data.1.total', 2998)
            ->assertJsonPath('data.1.items_count', 2)
            ->assertJsonMissingPath('data.1.stripe_session_id');
    }

    public function test_orders_are_paginated(): void
    {
        Order::factory()->count(11)->for($this->customer)->create();

        $this->actingAs($this->customer)
            ->getJson('/api/orders?page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.total', 11);
    }

    public function test_customer_can_see_own_order_with_items(): void
    {
        $order = Order::factory()->for($this->customer)->create();
        OrderItem::factory()->for($order)->create([
            'product_name' => 'Majica',
            'unit_price' => 1499,
            'quantity' => 2,
        ]);

        $this->actingAs($this->customer)
            ->getJson("/api/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $order->id)
            ->assertJsonPath('data.items.0.product_name', 'Majica')
            ->assertJsonPath('data.items.0.subtotal', 2998);
    }

    public function test_customer_cannot_see_someone_elses_order(): void
    {
        $order = Order::factory()->create();

        $this->actingAs($this->customer)
            ->getJson("/api/orders/{$order->id}")
            ->assertNotFound()
            ->assertJsonPath('message', 'Porudžbina nije pronađena.')
            ->assertJsonMissingPath('data');
    }

    public function test_admin_cannot_see_customers_order_through_customer_route(): void
    {
        $order = Order::factory()->for($this->customer)->create();

        // Admin pregled svih porudžbina je posebna ruta (Deo 3).
        $this->actingAs(User::factory()->admin()->create())
            ->getJson("/api/orders/{$order->id}")
            ->assertNotFound();
    }

    public function test_missing_or_invalid_order_returns_404(): void
    {
        $this->actingAs($this->customer);

        $this->getJson('/api/orders/999')->assertNotFound();
        $this->getJson('/api/orders/abc')->assertNotFound();
    }
}
