<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SizePreset;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed katalog Kaeggie khusus lingkungan local/testing.
     * Nilai harga, stok, berat, dan dimensi paket vakum bertanda DATA UJI adalah placeholder uji coba.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $category = Category::firstOrCreate(
            ['slug' => 'hugging-pillow'],
            ['name' => 'Hugging Pillow']
        );

        $product = Product::updateOrCreate(
            ['slug' => 'hugging-pillow'],
            [
                'name' => 'Hugging Pillow',
                'description' => 'Bantal peluk bayi dan anak dari Kaeggie. Dikirim dalam kondisi vakum.',
                'price' => 150000, // DATA UJI
                'stock' => 40, // DATA UJI
                'category_id' => $category->id,
                'image' => null,
            ]
        );

        $presetsByCode = SizePreset::all()->keyBy(fn (SizePreset $p) => strtoupper($p->code));

        // DATA UJI hanya untuk harga & stok; berat/dimensi/usia mengikuti preset di menu Ukuran
        $variants = [
            [
                'name' => 'S',
                'price' => 150000, // DATA UJI
                'stock' => 10, // DATA UJI
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'M',
                'price' => 190000, // DATA UJI
                'stock' => 10, // DATA UJI
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'L',
                'price' => 240000, // DATA UJI
                'stock' => 10, // DATA UJI
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'XL',
                'price' => 320000, // DATA UJI
                'stock' => 10, // DATA UJI
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'name' => 'XXL',
                'price' => 0, // DATA UJI (belum tersedia)
                'stock' => 0, // DATA UJI
                'sort_order' => 5,
                'is_active' => true,
            ],
        ];

        foreach ($variants as $variant) {
            $preset = $presetsByCode->get(strtoupper($variant['name']));

            ProductVariant::updateOrCreate(
                ['product_id' => $product->id, 'name' => $variant['name']],
                array_merge($variant, [
                    'size_preset_id' => $preset?->id,
                    'custom_specs' => false,
                    'pack_weight_g' => null,
                    'pack_length_cm' => null,
                    'pack_width_cm' => null,
                    'pack_height_cm' => null,
                    'flat_width_cm' => null,
                    'flat_length_cm' => null,
                    'age_recommendation' => null,
                ])
            );
        }
    }
}
