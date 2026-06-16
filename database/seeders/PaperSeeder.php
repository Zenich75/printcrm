<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Paper;
use Illuminate\Database\Seeder;

class PaperSeeder extends Seeder
{
    public function run(): void
    {
        $papers = [
            ['name' => 'Coated 130gsm', 'weight_gsm' => '130gsm', 'price_per_sheet' => 15, 'delivery_cost' => 0],
            ['name' => 'Coated 250gsm', 'weight_gsm' => '250gsm', 'price_per_sheet' => 30, 'delivery_cost' => 0],
            ['name' => 'Coated 300gsm', 'weight_gsm' => '300gsm', 'price_per_sheet' => 45, 'delivery_cost' => 500],
            ['name' => 'Uncoated 80gsm', 'weight_gsm' => '80gsm', 'price_per_sheet' => 8, 'delivery_cost' => 0],
        ];

        foreach ($papers as $paper) {
            Paper::firstOrCreate(['name' => $paper['name']], $paper);
        }
    }
}
