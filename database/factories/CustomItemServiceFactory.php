<?php

namespace Database\Factories;

use App\Models\CustomItemService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomItemService>
 */
class CustomItemServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'order_item_id'          => null,
            'custom_service_id'      => null,
            'service_name_snapshot'  => fake()->words(2, true),
            'pricing_model_snapshot' => 'per_size',
            'price_snapshot'         => 100,
            'manual_quantity'        => null,
            'calculated_cost'        => 0,
            'include_in_description' => false,
        ];
    }
}
