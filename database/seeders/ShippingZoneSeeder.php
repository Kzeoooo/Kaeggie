<?php

namespace Database\Seeders;

use App\Models\ShippingZone;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ShippingZoneSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed 6 zona pengiriman JNE REG dari origin Jakarta.
     */
    public function run(): void
    {
        $zones = [
            [
                'name' => 'Jabodetabek',
                'slug' => 'jabodetabek',
                'courier' => 'JNE',
                'service' => 'REG',
                'rate_per_kg' => 10000,
                'etd_min_days' => 1,
                'etd_max_days' => 2,
                'provinces' => ['DKI Jakarta'],
                'is_active' => true,
            ],
            [
                'name' => 'Jawa & Bali',
                'slug' => 'jawa-bali',
                'courier' => 'JNE',
                'service' => 'REG',
                'rate_per_kg' => 18000,
                'etd_min_days' => 2,
                'etd_max_days' => 3,
                'provinces' => ['Jawa Barat', 'Banten', 'Jawa Tengah', 'DI Yogyakarta', 'Jawa Timur', 'Bali'],
                'is_active' => true,
            ],
            [
                'name' => 'Sumatera',
                'slug' => 'sumatera',
                'courier' => 'JNE',
                'service' => 'REG',
                'rate_per_kg' => 28000,
                'etd_min_days' => 3,
                'etd_max_days' => 5,
                'provinces' => [
                    'Aceh',
                    'Sumatera Utara',
                    'Sumatera Barat',
                    'Riau',
                    'Kepulauan Riau',
                    'Jambi',
                    'Sumatera Selatan',
                    'Bengkulu',
                    'Lampung',
                    'Kepulauan Bangka Belitung',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Kalimantan & NTB',
                'slug' => 'kalimantan-ntb',
                'courier' => 'JNE',
                'service' => 'REG',
                'rate_per_kg' => 35000,
                'etd_min_days' => 4,
                'etd_max_days' => 6,
                'provinces' => [
                    'Kalimantan Barat',
                    'Kalimantan Tengah',
                    'Kalimantan Selatan',
                    'Kalimantan Timur',
                    'Kalimantan Utara',
                    'Nusa Tenggara Barat',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Sulawesi',
                'slug' => 'sulawesi',
                'courier' => 'JNE',
                'service' => 'REG',
                'rate_per_kg' => 40000,
                'etd_min_days' => 4,
                'etd_max_days' => 7,
                'provinces' => [
                    'Sulawesi Utara',
                    'Gorontalo',
                    'Sulawesi Tengah',
                    'Sulawesi Barat',
                    'Sulawesi Selatan',
                    'Sulawesi Tenggara',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Indonesia Timur',
                'slug' => 'indonesia-timur',
                'courier' => 'JNE',
                'service' => 'REG',
                'rate_per_kg' => 55000,
                'etd_min_days' => 5,
                'etd_max_days' => 10,
                'provinces' => [
                    'Nusa Tenggara Timur',
                    'Maluku',
                    'Maluku Utara',
                    'Papua',
                    'Papua Barat',
                    'Papua Tengah',
                    'Papua Pegunungan',
                    'Papua Selatan',
                    'Papua Barat Daya',
                ],
                'is_active' => true,
            ],
        ];

        foreach ($zones as $zone) {
            ShippingZone::updateOrCreate(
                ['slug' => $zone['slug']],
                $zone
            );
        }
    }
}
