<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use App\Services\OrderNumberService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'number'         => app(OrderNumberService::class)->generate(),
            'manager_id'     => User::factory()->state(['role' => 'manager', 'must_change_password' => false]),
            'status'         => 'draft',
            'payment_status' => 'unpaid',
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => 'draft']);
    }

    public function new_status(): static
    {
        return $this->state(['status' => 'new']);
    }

    public function inwork(): static
    {
        return $this->state(['status' => 'inwork']);
    }

    public function toprint(): static
    {
        return $this->state(['status' => 'toprint']);
    }

    public function tosend(): static
    {
        return $this->state(['status' => 'tosend']);
    }

    public function sent(): static
    {
        return $this->state(['status' => 'sent']);
    }
}
