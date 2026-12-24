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
            $variantS = $product->variants()->where('name', 'S')->firstOrFail();
            $this->assertNotNull($variantS->size_preset_id);
            $this->assertFalse($variantS->custom_specs);
            $this->assertSame(13, $variantS->effective_flat_width_cm);
            $this->assertSame(30, $variantS->effective_flat_length_cm);
            $this->assertSame('Newborn - 1 tahun', $variantS->effective_age_recommendation);

            $variantXxl = $product->variants()->where('name', 'XXL')->firstOrFail();
            $this->assertNotNull($variantXxl->size_preset_id);
            $this->assertFalse($variantXxl->custom_specs);
            $this->assertNull($variantXxl->effective_flat_width_cm);
            $this->assertNull($variantXxl->effective_flat_length_cm);
            $this->assertNull($variantXxl->effective_age_recommendation);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
