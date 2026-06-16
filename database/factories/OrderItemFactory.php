<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'order_id'         => Order::factory(),
            'type'             => 'product',
            'name_snapshot'    => fake()->words(3, true),
            'quantity'         => fake()->numberBetween(1, 100),
            'price_calculated' => fake()->numberBetween(1000, 100000),
            'sort_order'       => 1,
        ];
    }

    public function custom(): static
    {
        return $this->state(['type' => 'custom']);
    }

    public function product(): static
    {
        return $this->state(['type' => 'product']);
    }
}
