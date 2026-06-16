<?php

namespace Database\Factories;

use App\Models\BankTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankTransaction>
 */
class BankTransactionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'external_id'      => fake()->unique()->uuid(),
            'amount'           => fake()->numberBetween(1000, 1000000),
            'description'      => fake()->sentence(),
            'transaction_date' => fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'is_processed'     => false,
        ];
    }

    public function processed(): static
    {
        return $this->state(['is_processed' => true]);
    }
}
