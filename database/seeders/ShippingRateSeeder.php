<?php

namespace Database\Seeders;

use App\Models\ShippingRate;
use Illuminate\Database\Seeder;

class ShippingRateSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $sampleRates = [
            [
                'courier' => 'JNE',
                'service' => 'REG',
                'province' => 'DKI Jakarta',
                'city_keyword' => null,
                'rate_per_kg' => 10000,
                'etd_min_days' => 1,
                'etd_max_days' => 2,
                'is_active' => true,
                'notes' => 'DATA UJI - BUKAN TARIF JNE',
            ],
            [
                'courier' => 'JNE',
                'service' => 'REG',
                'province' => 'Jawa Barat',
                'city_keyword' => null,
                'rate_per_kg' => 18000,
                'etd_min_days' => 2,
                'etd_max_days' => 3,
                'is_active' => true,
                'notes' => 'DATA UJI - BUKAN TARIF JNE',
            ],
            [
                'courier' => 'JNE',
                'service' => 'REG',
                'province' => 'Jawa Barat',
                'city_keyword' => 'bekasi',
                'rate_per_kg' => 10000,
                'etd_min_days' => 1,
                'etd_max_days' => 2,
                'is_active' => true,
                'notes' => 'DATA UJI - BUKAN TARIF JNE',
            ],
            [
                'courier' => 'JNE',
                'service' => 'REG',
                'province' => 'Jawa Timur',
                'city_keyword' => null,
                'rate_per_kg' => 20000,
                'etd_min_days' => 2,
                'etd_max_days' => 4,
                'is_active' => true,
                'notes' => 'DATA UJI - BUKAN TARIF JNE',
            ],
            [
                'courier' => 'JNE',
                'service' => 'REG',
                'province' => 'Sumatera Utara',
                'city_keyword' => null,
                'rate_per_kg' => 28000,
                'etd_min_days' => 3,
                'etd_max_days' => 5,
                'is_active' => true,
                'notes' => 'DATA UJI - BUKAN TARIF JNE',
            ],
        ];

        foreach ($sampleRates as $row) {
            $query = ShippingRate::where('courier', $row['courier'])
                ->where('service', $row['service'])
                ->where('province', $row['province']);

            if ($row['city_keyword'] === null) {
                $query->whereNull('city_keyword');
            } else {
                $query->where('city_keyword', $row['city_keyword']);
            }

            if (! $query->exists()) {
                ShippingRate::create($row);
            }
        }
    }
}
