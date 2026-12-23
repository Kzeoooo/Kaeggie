<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\ShippingSetting;
use App\Models\SizePreset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminShippingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_non_admin_cannot_access_admin_shipping_routes(): void
    {
        $this->get(route('admin.shipping.rates.index'))->assertRedirect(route('login'));
        $this->get(route('admin.shipping.settings.edit'))->assertRedirect(route('login'));
        $this->get(route('admin.shipping.test'))->assertRedirect(route('login'));

        $customer = User::factory()->create(['role' => 'user']);
        $this->actingAs($customer)->get(route('admin.shipping.rates.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.shipping.settings.edit'))->assertForbidden();
        $this->actingAs($customer)->put(route('admin.shipping.settings.update'), [])->assertForbidden();
        $this->actingAs($customer)->get(route('admin.shipping.test'))->assertForbidden();
    }

    public function test_admin_can_crud_shipping_rates_and_seed_provinces(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.shipping.rates.store'), [
                'courier' => 'JNE',
                'service' => 'REG',
                'province' => 'Jawa Barat',
                'city_keyword' => 'bekasi',
                'rate_per_kg' => 11000,
                'etd_min_days' => 1,
                'etd_max_days' => 2,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.shipping.rates.index'));

        $rate = ShippingRate::where('province', 'Jawa Barat')->where('city_keyword', 'bekasi')->firstOrFail();
        $this->assertSame(11000, $rate->rate_per_kg);
        $this->assertTrue($rate->is_active);

        $this->actingAs($admin)
            ->put(route('admin.shipping.rates.update', $rate), [
                'courier' => 'JNE',
                'service' => 'REG',
                'province' => 'Jawa Barat',
                'city_keyword' => 'bekasi',
                'rate_per_kg' => 12500,
                'etd_min_days' => 1,
                'etd_max_days' => 2,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.shipping.rates.index'));

        $this->assertSame(12500, $rate->fresh()->rate_per_kg);

        $this->actingAs($admin)
            ->post(route('admin.shipping.rates.seedProvinces'))
            ->assertRedirect(route('admin.shipping.rates.index'));

        $this->assertSame(count(config('shipping.provinces')) + 1, ShippingRate::count());

        $this->actingAs($admin)
            ->delete(route('admin.shipping.rates.destroy', $rate))
            ->assertRedirect(route('admin.shipping.rates.index'));

        $this->assertDatabaseMissing('shipping_rates', ['id' => $rate->id]);
    }

    public function test_csv_import_rejects_entire_file_on_error_upserts_valid_rows_and_exports_template(): void
    {
        $admin = User::factory()->admin()->create();

        $badCsv = implode("\n", [
            'courier,service,province,city_keyword,rate_per_kg,etd_min_days,etd_max_days,is_active',
            'JNE,REG,DKI Jakarta,,10000,1,2,1',
            'JNE,REG,Provinsi Palsu,,15000,2,3,1',
        ]);
        $badFile = UploadedFile::fake()->createWithContent('bad.csv', $badCsv);

        $this->actingAs($admin)
            ->post(route('admin.shipping.rates.import'), ['csv_file' => $badFile])
            ->assertSessionHasErrors();

        $this->assertSame(0, ShippingRate::count());

        $validCsv = implode("\n", [
            'courier,service,province,city_keyword,rate_per_kg,etd_min_days,etd_max_days,is_active',
            'JNE,REG,dki jakarta,,10000,1,2,1',
            'JNE,REG,Jawa Barat,bekasi,11000,1,2,1',
        ]);
        $validFile = UploadedFile::fake()->createWithContent('valid.csv', $validCsv);

        $this->actingAs($admin)
            ->post(route('admin.shipping.rates.import'), ['csv_file' => $validFile])
            ->assertRedirect(route('admin.shipping.rates.index'));

        $this->assertSame(2, ShippingRate::count());

        // Re-import with updated rate for DKI Jakarta -> upsert without duplicate
        $upsertCsv = implode("\n", [
            'courier,service,province,city_keyword,rate_per_kg,etd_min_days,etd_max_days,is_active',
            'JNE,REG,DKI Jakarta,,10500,1,2,1',
        ]);
        $upsertFile = UploadedFile::fake()->createWithContent('upsert.csv', $upsertCsv);

        $this->actingAs($admin)
            ->post(route('admin.shipping.rates.import'), ['csv_file' => $upsertFile])
            ->assertRedirect(route('admin.shipping.rates.index'));

        $this->assertSame(2, ShippingRate::count());
        $this->assertSame(10500, ShippingRate::where('province', 'DKI Jakarta')->firstOrFail()->rate_per_kg);

        $this->actingAs($admin)->get(route('admin.shipping.rates.export'))->assertOk();
        $this->actingAs($admin)->get(route('admin.shipping.rates.template'))->assertOk();
    }

    public function test_admin_can_update_shipping_settings_and_run_shipping_tester_without_creating_orders(): void
    {
        $admin = User::factory()->admin()->create();
        ShippingRate::create([
            'courier' => 'JNE',
            'service' => 'REG',
            'province' => 'Jawa Barat',
            'city_keyword' => 'bekasi',
            'rate_per_kg' => 11000,
            'etd_min_days' => 1,
            'etd_max_days' => 2,
            'is_active' => true,
        ]);

        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'name' => 'Hugging Pillow']);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => 190000,
            'stock' => 10,
            'pack_weight_g' => 650,
            'pack_length_cm' => 40,
            'pack_width_cm' => 30,
            'pack_height_cm' => 20, // 4 kg volumetric
        ]);

        $this->actingAs($admin)
            ->post(route('admin.shipping.test'), [
                'province' => 'Jawa Barat',
                'city' => 'Kota Bekasi',
                'items' => [['variant_id' => $variant->id, 'qty' => 1]],
            ])
            ->assertOk()
            ->assertSee('Kata kunci kota: bekasi')
            ->assertSee('Tidak memengaruhi ongkir saat saklar volumetrik mati')
            ->assertSee('11.000');

        // Enable volumetric & handling fee
        $this->actingAs($admin)
            ->put(route('admin.shipping.settings.update'), [
                'use_volumetric' => '1',
                'volumetric_divisor' => 6000,
                'rounding_tolerance_g' => 0,
                'min_chargeable_kg' => 1,
                'max_chargeable_kg' => 100,
                'handling_fee' => 2000,
            ])
            ->assertRedirect(route('admin.shipping.settings.edit'));

        $this->assertTrue(ShippingSetting::current()->use_volumetric);

        $this->actingAs($admin)
            ->post(route('admin.shipping.test'), [
                'province' => 'Jawa Barat',
                'city' => 'Kota Bekasi',
                'items' => [['variant_id' => $variant->id, 'qty' => 1]],
            ])
            ->assertOk()
            ->assertSee('Dipakai')
            ->assertSee('46.000'); // 4 kg * 11000 + 2000

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_size_preset_dimension_warning_only_shows_when_use_volumetric_is_true(): void
    {
        $admin = User::factory()->admin()->create();

        SizePreset::query()->update([
            'is_provisional' => false,
            'pack_weight_g' => 500,
            'pack_length_cm' => null,
            'pack_width_cm' => null,
            'pack_height_cm' => null,
        ]);

        // Volumetric off -> no size-preset incomplete banner
        $this->actingAs($admin)
            ->withSession(['login_as' => 'admin'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Data Preset Ukuran Belum Lengkap')
            ->assertSee('provinsi belum punya tarif aktif');

        // Volumetric on -> missing dimensions triggers banner
        ShippingSetting::current()->update(['use_volumetric' => true]);

        $this->actingAs($admin)
            ->withSession(['login_as' => 'admin'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Data Preset Ukuran Belum Lengkap');
    }
}
