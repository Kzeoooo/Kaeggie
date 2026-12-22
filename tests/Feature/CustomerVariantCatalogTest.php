<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerVariantCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_and_product_detail_display_variants_images_and_menyusul_for_null_xxl(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/hugging-main.jpg', 'fake');
        Storage::disk('public')->put('product-variants/hugging-s.jpg', 'fake');

        $category = Category::factory()->create(['name' => 'Bantal Bambu']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Hugging Pillow',
            'slug' => 'hugging-pillow',
            'image' => 'products/hugging-main.jpg',
        ]);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'S',
            'price' => 150000,
            'stock' => 5,
            'flat_width_cm' => 13,
            'flat_length_cm' => 30,
            'age_recommendation' => 'Newborn - 1 tahun',
            'image_path' => 'product-variants/hugging-s.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => 190000,
            'stock' => 3,
            'flat_width_cm' => 18,
            'flat_length_cm' => 38,
            'age_recommendation' => '1 - 2 tahun',
            'image_path' => null,
            'sort_order' => 2,
            'is_active' => true,
        ]);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'XXL',
            'price' => 290000,
            'stock' => 2,
            'flat_width_cm' => null,
            'flat_length_cm' => null,
            'age_recommendation' => null,
            'image_path' => null,
            'sort_order' => 5,
            'is_active' => true,
        ]);

        // Katalog menampilkan "Mulai dari Rp 150.000" dan foto produk
        $this->get('/products')
            ->assertOk()
            ->assertSee('Mulai dari Rp 150.000')
            ->assertSee('/storage/products/hugging-main.jpg', false);

        // Detail produk menampilkan semua varian aktif, panduan ukuran, Menyusul untuk XXL, dan catatan vakum
        $this->get('/products/' . $product->slug)
            ->assertOk()
            ->assertSee('S')
            ->assertSee('Newborn - 1 tahun')
            ->assertSee('13 x 30 cm')
            ->assertSee('XXL')
            ->assertSee('Menyusul')
            ->assertSee('Dikirim dalam kondisi vakum.')
            ->assertSee('hugging-s.jpg', false);
    }

    public function test_public_api_products_includes_active_variants_without_leaking_internal_fields(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/secret-path.jpg', 'fake');
        Storage::disk('public')->put('product-variants/s-photo.jpg', 'fake');

        $category = Category::factory()->create(['name' => 'Bantal']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Hugging Pillow API',
            'slug' => 'hugging-pillow-api',
            'image' => 'products/secret-path.jpg',
        ]);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'S',
            'sku' => 'SECRET-SKU-001',
            'image_path' => 'product-variants/s-photo.jpg',
            'price' => 150000,
            'stock' => 4,
            'pack_weight_g' => 350,
            'pack_length_cm' => 24,
            'pack_width_cm' => 16,
            'pack_height_cm' => 6,
            'is_active' => true,
        ]);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'Hidden',
            'price' => 999000,
            'stock' => 1,
            'is_active' => false,
        ]);

        $response = $this->getJson('/api/products')->assertOk();
        $json = $response->json();

        $item = $json['data'][0];
        $this->assertSame('Hugging Pillow API', $item['name']);
        $this->assertCount(1, $item['variants']);
        $this->assertSame('S', $item['variants'][0]['name']);
        $this->assertStringContainsString('/storage/product-variants/s-photo.jpg', $item['variants'][0]['image_url']);

        $this->assertArrayNotHasKey('image', $item);
        $this->assertArrayNotHasKey('pack_weight_g', $item['variants'][0]);
        $this->assertArrayNotHasKey('pack_length_cm', $item['variants'][0]);
        $this->assertArrayNotHasKey('sku', $item['variants'][0]);
        $this->assertArrayNotHasKey('image_path', $item['variants'][0]);
    }

    public function test_product_detail_renders_ajax_add_to_cart_handler_and_progressive_enhancement_attributes(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Bantal']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Hugging Pillow Ajax',
            'slug' => 'hugging-pillow-ajax',
        ]);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => 190000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('action="' . route('cart.add') . '"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('@submit.prevent="addToCart($event)"', false)
            ->assertSee('async addToCart(event)', false)
            ->assertSee('data-cart-count', false)
            ->assertSee('id="kaeggie-toast-region"', false);
    }
}
