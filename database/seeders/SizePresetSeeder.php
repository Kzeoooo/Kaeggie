<?php

namespace Database\Seeders;

use App\Models\SizePreset;
use Illuminate\Database\Seeder;

class SizePresetSeeder extends Seeder
{
    public function run(): void
    {
        $presets = [
            [
                'code' => 'S',
                'name' => 'S',
                'flat_width_cm' => 13,
                'flat_length_cm' => 30,
                'age_recommendation' => 'Newborn - 1 tahun',
                'pack_weight_g' => 400,
                'pack_length_cm' => null,
                'pack_width_cm' => null,
                'pack_height_cm' => null,
                'is_provisional' => true,
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'code' => 'M',
                'name' => 'M',
                'flat_width_cm' => 18,
                'flat_length_cm' => 38,
                'age_recommendation' => '1 - 2 tahun',
                'pack_weight_g' => 650,
                'pack_length_cm' => null,
                'pack_width_cm' => null,
                'pack_height_cm' => null,
                'is_provisional' => true,
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'code' => 'L',
                'name' => 'L',
                'flat_width_cm' => 25,
                'flat_length_cm' => 55,
                'age_recommendation' => '3 - 5 tahun',
                'pack_weight_g' => 900,
                'pack_length_cm' => null,
                'pack_width_cm' => null,
                'pack_height_cm' => null,
                'is_provisional' => true,
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'code' => 'XL',
                'name' => 'XL',
                'flat_width_cm' => 30,
                'flat_length_cm' => 86,
                'age_recommendation' => '6 tahun - dewasa',
                'pack_weight_g' => 1650,
                'pack_length_cm' => null,
                'pack_width_cm' => null,
                'pack_height_cm' => null,
                'is_provisional' => true,
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'code' => 'XXL',
                'name' => 'XXL',
                'flat_width_cm' => null,
                'flat_length_cm' => null,
                'age_recommendation' => null,
                'pack_weight_g' => 2800,
                'pack_length_cm' => null,
                'pack_width_cm' => null,
                'pack_height_cm' => null,
                'is_provisional' => true,
                'sort_order' => 5,
                'is_active' => true,
            ],
        ];

        foreach ($presets as $preset) {
            SizePreset::firstOrCreate(
                ['code' => $preset['code']],
                $preset
            );
        }
    }
}
