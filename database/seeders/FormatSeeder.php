<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Format;
use Illuminate\Database\Seeder;

class FormatSeeder extends Seeder
{
    public function run(): void
    {
        $formats = [
            ['name' => 'A3',    'width_mm' => 297, 'height_mm' => 420, 'units_per_sra3_sheet' => 2],
            ['name' => 'A4',    'width_mm' => 210, 'height_mm' => 297, 'units_per_sra3_sheet' => 4],
            ['name' => 'A5',    'width_mm' => 148, 'height_mm' => 210, 'units_per_sra3_sheet' => 8],
            ['name' => 'A6',    'width_mm' => 105, 'height_mm' => 148, 'units_per_sra3_sheet' => 16],
            ['name' => '10×15', 'width_mm' => 100, 'height_mm' => 150, 'units_per_sra3_sheet' => 20],
            ['name' => '15×21', 'width_mm' => 150, 'height_mm' => 210, 'units_per_sra3_sheet' => 8],
        ];

        foreach ($formats as $format) {
            Format::firstOrCreate(['name' => $format['name']], $format);
        }
    }
}
