<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_seeder_seeds_hugging_pillow_variants_in_testing_and_skips_in_production(): void
    {
        $originalEnv = $this->app['env'];

        try {
            $this->app['env'] = 'production';
            (new ProductSeeder())->run();
            $this->assertDatabaseCount('products', 0);
            $this->assertDatabaseCount('product_variants', 0);

            $this->app['env'] = 'testing';
            (new ProductSeeder())->run();

            $product = Product::where('slug', 'hugging-pillow')->first();
            $this->assertNotNull($product);
            $this->assertSame(5, $product->variants()->count());
            $this->assertDatabaseHas('product_variants', [
                'product_id' => $product->id,
                'name' => 'S',
                'flat_width_cm' => 13,
                'flat_length_cm' => 30,
                'age_recommendation' => 'Newborn - 1 tahun',
            ]);
            $this->assertDatabaseHas('product_variants', [
                'product_id' => $product->id,
                'name' => 'XXL',
                'flat_width_cm' => null,
                'flat_length_cm' => null,
                'age_recommendation' => null,
            ]);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
