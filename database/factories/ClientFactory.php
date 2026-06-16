<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name'    => fake()->company(),
            'phone'   => fake()->phoneNumber(),
            'email'   => fake()->unique()->companyEmail(),
            'company' => fake()->company(),
        ];
    }
}
