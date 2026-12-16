<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => Order::STATUS_PENDING,
            'total' => $this->faker->numberBetween(500, 50000),
            'currency' => config('store.currency'),
            'stripe_session_id' => null,
            'stripe_payment_intent_id' => null,
            'paid_at' => null,
        ];
    }

    /**
     * Porudžbina za koju je napravljena Stripe Checkout sesija (još nije plaćena).
     */
    public function withStripeSession(): static
    {
        return $this->state(fn (array $attributes) => [
            'stripe_session_id' => 'cs_test_'.Str::random(24),
        ]);
    }

    /**
     * Plaćena porudžbina (kao posle uspešne provere kod Stripe-a).
     */
    public function paid(): static
    {
        return $this->withStripeSession()->state(fn (array $attributes) => [
            'status' => Order::STATUS_PAID,
            'stripe_payment_intent_id' => 'pi_test_'.Str::random(24),
            'paid_at' => now(),
        ]);
    }
}
