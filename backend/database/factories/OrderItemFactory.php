<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'product_name' => ucfirst($this->faker->words(3, true)),
            'unit_price' => $this->faker->numberBetween(500, 20000),
            'quantity' => $this->faker->numberBetween(1, 3),
            // Uvek tačno unit_price * quantity, i kada test promeni cenu ili količinu.
            'subtotal' => fn (array $attributes) => $attributes['unit_price'] * $attributes['quantity'],
        ];
    }

    /**
     * Stavka za postojeći proizvod: naziv i cena se kopiraju iz proizvoda.
     */
    public function forProduct(Product $product): static
    {
        return $this->state(fn (array $attributes) => [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => $product->price,
        ]);
    }
}
