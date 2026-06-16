<?php

namespace Database\Factories;

use App\Models\CustomService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomService>
 */
class CustomServiceFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name'                   => fake()->words(2, true),
            'pricing_model'          => 'per_size',
            'is_default'             => false,
            'include_in_description' => false,
            'is_active'              => true,
            'archived_at'            => null,
        ];
    }

    public function perUnit(): static
    {
        return $this->state(['pricing_model' => 'per_unit']);
    }

    public function twoSided(): static
    {
        return $this->state(['pricing_model' => 'two_sided']);
    }

    public function sra3Sheet(): static
    {
        return $this->state(['pricing_model' => 'sra3_sheet']);
    }
}
