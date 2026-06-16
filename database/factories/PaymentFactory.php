<?php

namespace Database\Factories;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'order_id'            => null,
            'bank_transaction_id' => null,
            'amount'              => fake()->numberBetween(1000, 1000000),
            'payer_description'   => fake()->optional()->sentence(),
            'transaction_date'    => fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'is_matched_manually' => false,
            'created_by'          => null,
        ];
    }

    public function manual(): static
    {
        return $this->state(['is_matched_manually' => true]);
    }
}
