<?php

namespace Database\Factories;

use App\Models\Format;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Format>
 */
class FormatFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name'                 => fake()->randomElement(['A4', 'A5', 'A6', 'A3', '10x15']),
            'width_mm'             => 210,
            'height_mm'            => 148,
            'units_per_sra3_sheet' => 8,
            'is_active'            => true,
            'archived_at'          => null,
        ];
    }
}
