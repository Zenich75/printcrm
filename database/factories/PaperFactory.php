<?php

namespace Database\Factories;

use App\Models\Paper;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Paper>
 */
class PaperFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name'            => fake()->randomElement(['Coated 130gsm', 'Coated 250gsm', 'Coated 300gsm', 'Uncoated 80gsm']),
            'weight_gsm'      => '300gsm',
            'price_per_sheet' => 50,
            'delivery_cost'   => 0,
            'is_active'       => true,
            'archived_at'     => null,
        ];
    }
}
