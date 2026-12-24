<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductVariantSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_creates_standar_variant_and_backfills_order_items(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Hugging Pillow']);
        $productId = DB::table('products')->insertGetId([
            'category_id' => $category->id,
            'name' => 'Hugging Pillow Classic',
            'slug' => 'hugging-pillow-classic',
            'description' => 'Bantal peluk bayi',
            'price' => 180000,
            'stock' => 12,
            'image' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $orderId = DB::table('orders')->insertGetId([
            'user_id' => $user->id,
            'number' => 'ORD-MIG-001',
            'total' => 360000,
            'status' => 'pending',
            'payment_status' => 'pending',
            'recipient_name' => 'Ibu Sari',
            'address' => 'Jakarta',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $orderItemId = DB::table('order_items')->insertGetId([
            'order_id' => $orderId,
            'product_id' => $productId,
            'quantity' => 2,
            'price' => 180000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_22_000001_create_product_variants_table.php');
        $migration->down();
        $migration->up();

        $variant = ProductVariant::where('product_id', $productId)->first();
        $this->assertNotNull($variant);
        $this->assertSame('Standar', $variant->name);
        $this->assertSame(180000, $variant->price);
        $this->assertSame(12, $variant->stock);
        $this->assertNull($variant->image_path);
        $this->assertNull($variant->pack_weight_g);
        $this->assertTrue($variant->is_active);
        $this->assertFalse($variant->hasCompleteShippingDimensions());

        $item = OrderItem::findOrFail($orderItemId);
        $this->assertSame($variant->id, $item->variant_id);
        $this->assertSame('Hugging Pillow Classic', $item->product_name);
        $this->assertSame('Standar', $item->variant_name);
        $this->assertSame(180000, $item->unit_price);
    }

    public function test_product_accessors_and_variant_image_url_fallback(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/main.jpg', 'fake-image');
        Storage::disk('public')->put('variants/s.jpg', 'fake-image');

        $product = Product::factory()->create([
            'image' => 'products/main.jpg',
        ]);

        $v1 = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'S',
            'price' => 120000,
            'stock' => 5,
            'image_path' => 'variants/s.jpg',
            'sort_order' => 1,
        ]);

        $v2 = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => 150000,
            'stock' => 8,
            'image_path' => null,
            'sort_order' => 2,
        ]);

        $vInactive = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'XXL',
            'price' => 300000,
            'stock' => 20,
            'is_active' => false,
            'sort_order' => 3,
        ]);

        // Varian aktif dengan harga 0 tidak boleh menurunkan price_from menjadi Rp 0
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'XXXL',
            'price' => 0,
            'stock' => 0,
            'is_active' => true,
            'sort_order' => 4,
        ]);

        $product->load('variants');

        $this->assertSame(120000, $product->price_from);
        $this->assertSame(150000, $product->price_to);
        $this->assertSame(13, $product->total_stock);
        $this->assertTrue($product->has_multiple_variants);

        $this->assertStringContainsString('/storage/variants/s.jpg', $v1->image_url);
        $this->assertStringContainsString('/storage/products/main.jpg', $v2->image_url);

        $productWithoutImage = Product::factory()->create(['image' => null]);
        $vNoImg = ProductVariant::factory()->create([
            'product_id' => $productWithoutImage->id,
            'image_path' => null,
        ]);
        $this->assertStringContainsString('images/brand/logo-stacked-dark.png', $vNoImg->image_url);

        // Path with accidental storage/ prefix does not duplicate /storage/storage/
        $productWithPrefix = Product::factory()->create(['image' => 'storage/products/main.jpg']);
        $this->assertStringStartsWith('/storage/products/main.jpg', $productWithPrefix->image_url);
        $this->assertStringNotContainsString('/storage/storage/', $productWithPrefix->image_url);
    }

    public function test_public_image_url_is_relative_without_app_url_and_loads_in_admin_edit_preview(): void
    {
        Config::set('app.url', 'http://localhost');
        Storage::fake('public');
        Storage::disk('public')->put('products/pillow-rel.jpg', 'fake-image');
        Storage::disk('public')->put('product-variants/pillow-s.jpg', 'fake-image');

        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['image' => 'products/pillow-rel.jpg']);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'S',
            'image_path' => 'product-variants/pillow-s.jpg',
        ]);

        $this->assertSame('/storage/products/pillow-rel.jpg', $product->image_url);
        $this->assertStringNotContainsString('localhost', $product->image_url);
        $this->assertSame('/storage/product-variants/pillow-s.jpg', $variant->image_url);
        $this->assertStringNotContainsString('localhost', $variant->image_url);

        $this->actingAs($admin)
            ->get('/admin/products/' . $product->id . '/edit')
            ->assertOk()
            ->assertSee('pillow-rel.jpg', false)
            ->assertSee('pillow-s.jpg', false);
    }
}
