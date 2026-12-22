<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'name' => 'M',
            'sku' => null,
            'image_path' => null,
            'price' => 150000,
            'stock' => 10,
            'pack_weight_g' => 500,
            'pack_length_cm' => 30,
            'pack_width_cm' => 22,
            'pack_height_cm' => 8,
            'flat_width_cm' => 18,
            'flat_length_cm' => 38,
            'age_recommendation' => '1 - 2 tahun',
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
