<?php

namespace Database\Factories;

use App\Models\CustomItemDetail;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomItemDetail>
 */
class CustomItemDetailFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'order_item_id'     => OrderItem::factory()->custom(),
            'format_id'         => null,
            'paper_id'          => null,
            'actual_quantity'   => 0,
            'print_quantity'    => 0,
            'units_per_sheet'   => 1,
            'designer_id'       => null,
            'paper_delivery_cost' => 0,
            'client_description'  => null,
        ];
    }
}
