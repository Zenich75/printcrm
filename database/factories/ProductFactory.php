<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name'        => fake()->words(3, true),
            'sku'         => strtoupper(fake()->bothify('??-####')),
            'price'       => 1000,
            'is_active'   => true,
            'archived_at' => null,
        ];
    }
}
