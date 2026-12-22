<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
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

        // DATA UJI untuk harga, stok, berat paket jadi (gram), dan dimensi paket vakum (cm)
        $variants = [
            [
                'name' => 'S',
                'price' => 150000, // DATA UJI
                'stock' => 10, // DATA UJI
                'pack_weight_g' => 350, // DATA UJI
                'pack_length_cm' => 24, // DATA UJI
                'pack_width_cm' => 16, // DATA UJI
                'pack_height_cm' => 6, // DATA UJI
                'flat_width_cm' => 13,
                'flat_length_cm' => 30,
                'age_recommendation' => 'Newborn - 1 tahun',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'M',
                'price' => 190000, // DATA UJI
                'stock' => 10, // DATA UJI
                'pack_weight_g' => 500, // DATA UJI
                'pack_length_cm' => 28, // DATA UJI
                'pack_width_cm' => 20, // DATA UJI
                'pack_height_cm' => 8, // DATA UJI
                'flat_width_cm' => 18,
                'flat_length_cm' => 38,
                'age_recommendation' => '1 - 2 tahun',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'L',
                'price' => 240000, // DATA UJI
                'stock' => 10, // DATA UJI
                'pack_weight_g' => 750, // DATA UJI
                'pack_length_cm' => 34, // DATA UJI
                'pack_width_cm' => 24, // DATA UJI
                'pack_height_cm' => 10, // DATA UJI
                'flat_width_cm' => 25,
                'flat_length_cm' => 55,
                'age_recommendation' => '3 - 5 tahun',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'XL',
                'price' => 320000, // DATA UJI
                'stock' => 10, // DATA UJI
                'pack_weight_g' => 1100, // DATA UJI
                'pack_length_cm' => 42, // DATA UJI
                'pack_width_cm' => 30, // DATA UJI
                'pack_height_cm' => 12, // DATA UJI
                'flat_width_cm' => 30,
                'flat_length_cm' => 86,
                'age_recommendation' => '6 tahun - dewasa',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'name' => 'XXL',
                'price' => 0, // DATA UJI (belum tersedia)
                'stock' => 0, // DATA UJI
                'pack_weight_g' => null,
                'pack_length_cm' => null,
                'pack_width_cm' => null,
                'pack_height_cm' => null,
                'flat_width_cm' => null,
                'flat_length_cm' => null,
                'age_recommendation' => null,
                'sort_order' => 5,
                'is_active' => true,
            ],
        ];

        foreach ($variants as $variant) {
            ProductVariant::updateOrCreate(
                ['product_id' => $product->id, 'name' => $variant['name']],
                $variant
            );
        }
    }
}
