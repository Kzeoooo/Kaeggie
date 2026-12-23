<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SizePreset;
use App\Services\ShippingService;
use Database\Seeders\ShippingRateSeeder;
use Database\Seeders\SizePresetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SizePresetSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_variant_effective_accessors_follow_preset_and_reflect_preset_updates(): void
    {
        $presetM = SizePreset::where('code', 'M')->firstOrFail();

        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_preset_id' => $presetM->id,
            'custom_specs' => false,
            'name' => 'M',
            'pack_weight_g' => null,
            'pack_length_cm' => null,
            'pack_width_cm' => null,
            'pack_height_cm' => null,
            'flat_width_cm' => null,
            'flat_length_cm' => null,
            'age_recommendation' => null,
        ]);

        $this->assertSame(650, $variant->effective_pack_weight_g);
        $this->assertSame(18, $variant->effective_flat_width_cm);
        $this->assertSame(38, $variant->effective_flat_length_cm);
        $this->assertSame('1 - 2 tahun', $variant->effective_age_recommendation);
        $this->assertTrue($variant->hasCompleteShippingDimensions());

        $presetM->update([
            'pack_weight_g' => 1200,
            'pack_length_cm' => 30,
            'pack_width_cm' => 20,
            'pack_height_cm' => 10,
            'age_recommendation' => '1 - 3 tahun',
        ]);

        $freshVariant = $variant->fresh();
        $this->assertSame(1200, $freshVariant->effective_pack_weight_g);
        $this->assertSame(30, $freshVariant->effective_pack_length_cm);
        $this->assertSame(20, $freshVariant->effective_pack_width_cm);
        $this->assertSame(10, $freshVariant->effective_pack_height_cm);
        $this->assertSame('1 - 3 tahun', $freshVariant->effective_age_recommendation);

        $this->seed(ShippingRateSeeder::class);

        $shipping = app(ShippingService::class)->calculate(
            [['variant' => $freshVariant, 'qty' => 1]],
            'DKI Jakarta',
            'Jakarta Selatan'
        );
        $this->assertSame(1200, $shipping['actual_weight_g']);
        $this->assertSame(2, $shipping['chargeable_kg']);
    }

    public function test_custom_specs_variant_uses_its_own_values_instead_of_preset(): void
    {
        $presetS = SizePreset::where('code', 'S')->firstOrFail();

        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size_preset_id' => $presetS->id,
            'custom_specs' => true,
            'name' => 'S',
            'pack_weight_g' => 520,
            'pack_length_cm' => 25,
            'pack_width_cm' => 15,
            'pack_height_cm' => 8,
            'flat_width_cm' => 14,
            'flat_length_cm' => 32,
            'age_recommendation' => 'Custom 0 - 1 tahun',
        ]);

        $this->assertSame(520, $variant->effective_pack_weight_g);
        $this->assertSame(25, $variant->effective_pack_length_cm);
        $this->assertSame(14, $variant->effective_flat_width_cm);
        $this->assertSame('Custom 0 - 1 tahun', $variant->effective_age_recommendation);
    }

    public function test_size_preset_seeder_does_not_overwrite_admin_changes(): void
    {
        $presetL = SizePreset::where('code', 'L')->firstOrFail();
        $this->assertTrue($presetL->is_provisional);

        $presetL->update([
            'pack_weight_g' => 980,
            'is_provisional' => false,
        ]);

        (new SizePresetSeeder())->run();

        $presetL->refresh();
        $this->assertSame(980, $presetL->pack_weight_g);
        $this->assertFalse($presetL->is_provisional);
    }

    public function test_migration_backfills_custom_specs_and_size_preset_id_from_existing_variants(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $withWeightId = DB::table('product_variants')->insertGetId([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => 180000,
            'stock' => 5,
            'pack_weight_g' => 777,
            'custom_specs' => false,
            'size_preset_id' => null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $withoutWeightId = DB::table('product_variants')->insertGetId([
            'product_id' => $product->id,
            'name' => 'xl',
            'price' => 250000,
            'stock' => 5,
            'pack_weight_g' => null,
            'custom_specs' => false,
            'size_preset_id' => null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_22_000003_create_size_presets_table.php');
        $migration->down();
        $migration->up();

        $withWeight = DB::table('product_variants')->find($withWeightId);
        $withoutWeight = DB::table('product_variants')->find($withoutWeightId);
        $presetXl = SizePreset::where('code', 'XL')->firstOrFail();

        $this->assertTrue((bool) $withWeight->custom_specs);
        $this->assertNull($withWeight->size_preset_id);
        $this->assertSame(777, (int) $withWeight->pack_weight_g);

        $this->assertFalse((bool) $withoutWeight->custom_specs);
        $this->assertSame($presetXl->id, (int) $withoutWeight->size_preset_id);
    }
}
