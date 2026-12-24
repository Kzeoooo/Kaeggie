<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SizePreset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductVariantTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_product_variants_and_upload_replace_remove_images(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create(['name' => 'Hugging Pillow']);

        $mainImage = UploadedFile::fake()->image('main.jpg', 400, 400);
        $variantImage = UploadedFile::fake()->image('variant-s.png', 300, 300);

        $this->actingAs($admin)
            ->post('/admin/products', [
                'name' => 'Hugging Pillow',
                'description' => 'Bantal peluk bambu',
                'category_id' => $category->id,
                'image' => $mainImage,
                'variants' => [
                    [
                        'name' => 'S',
                        'price' => 150000,
                        'stock' => 10,
                        'pack_weight_g' => 350,
                        'pack_length_cm' => 24,
                        'pack_width_cm' => 16,
                        'pack_height_cm' => 6,
                        'flat_width_cm' => 13,
                        'flat_length_cm' => 30,
                        'age_recommendation' => 'Newborn - 1 tahun',
                        'sort_order' => 1,
                        'is_active' => 1,
                        'image' => $variantImage,
                    ],
                    [
                        'name' => 'M',
                        'price' => 190000,
                        'stock' => 8,
                        'pack_weight_g' => 500,
                        'pack_length_cm' => 28,
                        'pack_width_cm' => 20,
                        'pack_height_cm' => 8,
                        'flat_width_cm' => 18,
                        'flat_length_cm' => 38,
                        'age_recommendation' => '1 - 2 tahun',
                        'sort_order' => 2,
                        'is_active' => 1,
                    ],
                ],
            ])
            ->assertRedirect('/admin/products');

        $product = Product::where('name', 'Hugging Pillow')->firstOrFail();
        $this->assertNotNull($product->image);
        Storage::disk('public')->assertExists($product->image);

        $variantS = $product->variants()->where('name', 'S')->firstOrFail();
        $this->assertNotNull($variantS->image_path);
        Storage::disk('public')->assertExists($variantS->image_path);

        $oldMainPath = $product->image;
        $oldVariantPath = $variantS->image_path;
        $newVariantImage = UploadedFile::fake()->image('variant-s-new.webp', 300, 300);

        // Replace variant S image & remove main image
        $this->actingAs($admin)
            ->put('/admin/products/' . $product->id, [
                'name' => 'Hugging Pillow',
                'description' => 'Bantal peluk bambu',
                'category_id' => $category->id,
                'remove_image' => 1,
                'variants' => [
                    [
                        'id' => $variantS->id,
                        'name' => 'S',
                        'price' => 155000,
                        'stock' => 12,
                        'pack_weight_g' => 350,
                        'pack_length_cm' => 24,
                        'pack_width_cm' => 16,
                        'pack_height_cm' => 6,
                        'sort_order' => 1,
                        'is_active' => 1,
                        'image' => $newVariantImage,
                    ],
                ],
            ])
            ->assertRedirect('/admin/products');

        $product->refresh();
        $variantS->refresh();

        $this->assertNull($product->image);
        Storage::disk('public')->assertMissing($oldMainPath);
        Storage::disk('public')->assertMissing($oldVariantPath);
        Storage::disk('public')->assertExists($variantS->image_path);
        $this->assertDatabaseMissing('product_variants', ['product_id' => $product->id, 'name' => 'M']);
    }

    public function test_active_variant_without_weight_or_dimensions_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        $this->actingAs($admin)
            ->post('/admin/products', [
                'name' => 'Hugging Pillow',
                'category_id' => $category->id,
                'variants' => [
                    [
                        'name' => 'S',
                        'price' => 150000,
                        'stock' => 5,
                        'is_active' => 1,
                    ],
                ],
            ])
            ->assertSessionHasErrors('variants.0.pack_weight_g');
    }

    public function test_used_variant_in_order_items_is_deactivated_instead_of_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $product = Product::factory()->create();

        $usedVariant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'S',
            'stock' => 5,
            'is_active' => true,
        ]);
        $keptVariant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'M',
            'stock' => 7,
            'is_active' => true,
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'number' => 'ORD-USED-VAR-1',
            'total' => 150000,
            'status' => 'pending',
            'payment_status' => 'pending',
            'recipient_name' => 'Ibu Maya',
            'address' => 'Jakarta',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variant_id' => $usedVariant->id,
            'product_name' => $product->name,
            'variant_name' => 'S',
            'unit_price' => 150000,
            'quantity' => 1,
            'price' => 150000,
        ]);

        $this->actingAs($admin)
            ->put('/admin/products/' . $product->id, [
                'name' => $product->name,
                'category_id' => $product->category_id,
                'variants' => [
                    [
                        'id' => $keptVariant->id,
                        'name' => 'M',
                        'price' => 190000,
                        'stock' => 7,
                        'pack_weight_g' => 500,
                        'pack_length_cm' => 28,
                        'pack_width_cm' => 20,
                        'pack_height_cm' => 8,
                        'is_active' => 1,
                    ],
                ],
            ])
            ->assertRedirect('/admin/products')
            ->assertSessionHas('warning');

        $usedVariant->refresh();
        $this->assertFalse($usedVariant->is_active);
        $this->assertSame(0, $usedVariant->stock);
    }

    public function test_upload_supports_images_up_to_5mb_resizes_above_1600px_and_rejects_above_5mb(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        // Wide image (> 1600px) & under 5 MB accepted, resized to <= 1600px
        $mainWide = UploadedFile::fake()->image('main-wide.png', 2400, 1200)->size(2048);
        $variantValid = UploadedFile::fake()->image('variant-valid.jpg', 1800, 1800)->size(2048);

        $this->actingAs($admin)
            ->post('/admin/products', [
                'name' => 'Pillow Compressed',
                'category_id' => $category->id,
                'image' => $mainWide,
                'variants' => [
                    [
                        'name' => 'S',
                        'price' => 150000,
                        'stock' => 5,
                        'pack_weight_g' => 350,
                        'is_active' => 1,
                        'image' => $variantValid,
                    ],
                ],
            ])
            ->assertRedirect('/admin/products');

        $product = Product::where('name', 'Pillow Compressed')->firstOrFail();
        $variant = $product->variants()->firstOrFail();
        $this->assertNotNull($product->image);
        $this->assertNotNull($variant->image_path);
        Storage::disk('public')->assertExists($product->image);
        Storage::disk('public')->assertExists($variant->image_path);

        if (extension_loaded('gd') && function_exists('getimagesizefromstring')) {
            $storedMain = Storage::disk('public')->get($product->image);
            $info = getimagesizefromstring($storedMain);
            $this->assertNotFalse($info);
            $this->assertLessThanOrEqual(1600, $info[0]);
            $this->assertSame(800, $info[1]);
        }

        // > 5 MB rejected with Indonesian message for both main and variant
        $tooLargeMain = UploadedFile::fake()->image('too-large.jpg', 600, 600)->size(6000);
        $tooLargeVariant = UploadedFile::fake()->image('too-large-var.jpg', 600, 600)->size(6000);
        $response = $this->actingAs($admin)
            ->post('/admin/products', [
                'name' => 'Pillow 6MB',
                'category_id' => $category->id,
                'image' => $tooLargeMain,
                'variants' => [
                    [
                        'name' => 'S',
                        'price' => 150000,
                        'stock' => 5,
                        'pack_weight_g' => 350,
                        'is_active' => 1,
                        'image' => $tooLargeVariant,
                    ],
                ],
            ]);

        $response->assertSessionHasErrors(['image', 'variants.0.image']);
        $this->assertSame('Ukuran foto maksimal 5 MB.', session('errors')->first('image'));
        $this->assertSame('Ukuran foto maksimal 5 MB.', session('errors')->first('variants.0.image'));
    }

    public function test_admin_can_create_and_edit_product_using_size_presets_and_manual_mode(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $presetS = SizePreset::where('code', 'S')->firstOrFail();
        $presetM = SizePreset::where('code', 'M')->firstOrFail();

        // Create with presets S and M (only size_preset_id, price, stock, is_active)
        $this->actingAs($admin)
            ->post('/admin/products', [
                'name' => 'Pillow Preset',
                'category_id' => $category->id,
                'variants' => [
                    [
                        'size_preset_id' => $presetS->id,
                        'price' => 150000,
                        'stock' => 10,
                        'is_active' => 1,
                    ],
                    [
                        'size_preset_id' => $presetM->id,
                        'price' => 190000,
                        'stock' => 8,
                        'is_active' => 1,
                    ],
                ],
            ])
            ->assertRedirect('/admin/products');

        $product = Product::where('name', 'Pillow Preset')->firstOrFail();
        $variantS = $product->variants()->where('name', 'S')->firstOrFail();
        $variantM = $product->variants()->where('name', 'M')->firstOrFail();

        $this->assertSame($presetS->id, $variantS->size_preset_id);
        $this->assertFalse($variantS->custom_specs);
        $this->assertSame(400, $variantS->effective_pack_weight_g);
        $this->assertSame('Newborn - 1 tahun', $variantS->effective_age_recommendation);

        $this->assertSame($presetM->id, $variantM->size_preset_id);
        $this->assertFalse($variantM->custom_specs);
        $this->assertSame(650, $variantM->effective_pack_weight_g);
        $this->assertSame('1 - 2 tahun', $variantM->effective_age_recommendation);

        // Duplicate preset in the same product is rejected
        $this->actingAs($admin)
            ->post('/admin/products', [
                'name' => 'Pillow Dup',
                'category_id' => $category->id,
                'variants' => [
                    ['size_preset_id' => $presetS->id, 'price' => 150000, 'stock' => 5, 'is_active' => 1],
                    ['size_preset_id' => $presetS->id, 'price' => 160000, 'stock' => 5, 'is_active' => 1],
                ],
            ])
            ->assertSessionHasErrors('variants.1.size_preset_id');

        // Active variant with preset that has no weight is rejected
        $emptyPreset = SizePreset::create([
            'code' => 'NO-WEIGHT',
            'name' => 'No Weight',
            'pack_weight_g' => null,
            'is_provisional' => true,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post('/admin/products', [
                'name' => 'Pillow No Weight',
                'category_id' => $category->id,
                'variants' => [
                    ['size_preset_id' => $emptyPreset->id, 'price' => 150000, 'stock' => 5, 'is_active' => 1],
                ],
            ])
            ->assertSessionHasErrors('variants.0.size_preset_id');

        // Edit: keep preset S, switch M or add manual variant, verify edit form loads both cleanly
        $this->actingAs($admin)
            ->put('/admin/products/' . $product->id, [
                'name' => 'Pillow Preset Updated',
                'category_id' => $category->id,
                'variants' => [
                    [
                        'id' => $variantS->id,
                        'size_preset_id' => $presetS->id,
                        'price' => 155000,
                        'stock' => 12,
                        'is_active' => 1,
                    ],
                    [
                        'id' => $variantM->id,
                        'size_preset_id' => null,
                        'custom_specs' => 1,
                        'name' => 'Custom M',
                        'price' => 205000,
                        'stock' => 6,
                        'pack_weight_g' => 720,
                        'age_recommendation' => 'Custom 1-3 thn',
                        'is_active' => 1,
                    ],
                ],
            ])
            ->assertRedirect('/admin/products');

        $variantS->refresh();
        $variantM->refresh();

        $this->assertSame($presetS->id, $variantS->size_preset_id);
        $this->assertFalse($variantS->custom_specs);
        $this->assertSame(155000, $variantS->price);

        $this->assertNull($variantM->size_preset_id);
        $this->assertTrue($variantM->custom_specs);
        $this->assertSame('Custom M', $variantM->name);
        $this->assertSame(720, $variantM->effective_pack_weight_g);
        $this->assertSame('Custom 1-3 thn', $variantM->effective_age_recommendation);

        $this->actingAs($admin)
            ->get('/admin/products/' . $product->id . '/edit')
            ->assertOk()
            ->assertSee('Atur di menu Ukuran')
            ->assertDontSee('Lainnya (isi manual)')
            ->assertDontSee('Nama Varian');
    }
}
