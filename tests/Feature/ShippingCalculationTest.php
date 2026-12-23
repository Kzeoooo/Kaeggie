<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\ShippingSetting;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\ShippingService;
use Database\Seeders\DatabaseSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Mockery\MockInterface;
use Tests\TestCase;

class ShippingCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_auto_seeding_when_shipping_rates_empty_and_production_seeder_skips_rates(): void
    {
        $this->assertSame(0, ShippingRate::count());

        $product = Product::factory()->create(['name' => 'Hugging Pillow']);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'S',
            'price' => 150000,
            'stock' => 10,
            'pack_weight_g' => 400,
        ]);

        try {
            app(ShippingService::class)->calculate([['variant' => $variant, 'qty' => 1]], 'DKI Jakarta', 'Jakarta');
            $this->fail('Expected DomainException when shipping_rates is empty.');
        } catch (DomainException $e) {
            $this->assertSame('Pengiriman ke wilayah ini belum tersedia.', $e->getMessage());
        }

        $this->assertSame(0, ShippingRate::count());

        config(['services.admin.email' => 'admin@kaeggie.com', 'services.admin.password' => 'StrongPass123!']);
        $this->app->detectEnvironment(fn () => 'production');
        try {
            (new DatabaseSeeder())->run();
        } finally {
            $this->app->detectEnvironment(fn () => 'testing');
        }

        $this->assertSame(0, ShippingRate::count());
    }

    public function test_shipping_rate_prevents_duplicate_null_city_keyword_and_null_rate_cannot_be_active(): void
    {
        $nullRate = ShippingRate::create([
            'courier' => 'JNE',
            'service' => 'REG',
            'province' => 'Bali',
            'city_keyword' => null,
            'rate_per_kg' => null,
            'is_active' => true,
        ]);

        $this->assertFalse($nullRate->is_active);

        $this->expectException(ValidationException::class);
        ShippingRate::create([
            'courier' => 'JNE',
            'service' => 'REG',
            'province' => 'Bali',
            'city_keyword' => null,
            'rate_per_kg' => 18000,
            'is_active' => true,
        ]);
    }

    public function test_actual_weight_only_and_volumetric_disabled_ignores_huge_dimensions(): void
    {
        ShippingRate::create([
            'courier' => 'JNE',
            'service' => 'REG',
            'province' => 'Sulawesi Selatan',
            'city_keyword' => null,
            'rate_per_kg' => 40000,
            'etd_min_days' => 4,
            'etd_max_days' => 7,
            'is_active' => true,
        ]);

        $setting = ShippingSetting::current();
        $this->assertFalse($setting->use_volumetric);

        $product = Product::factory()->create(['name' => 'Hugging Pillow']);
        // Actual 1200g, huge volumetric 50x40x30/6000 = 10 kg -> ignored when use_volumetric=false
        $bulky = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'XL',
            'price' => 320000,
            'stock' => 10,
            'pack_weight_g' => 1200,
            'pack_length_cm' => 50,
            'pack_width_cm' => 40,
            'pack_height_cm' => 30,
        ]);

        $result = app(ShippingService::class)->calculate(
            [['variant' => $bulky, 'qty' => 1]],
            'Sulawesi Selatan',
            'Makassar'
        );

        $this->assertFalse($result['volumetric_used']);
        $this->assertSame(1200, $result['actual_weight_g']);
        $this->assertSame(10000, $result['volumetric_info_g']);
        $this->assertSame(2, $result['chargeable_kg']);
        $this->assertSame(80000, $result['shipping_cost']);
    }

    public function test_volumetric_enabled_uses_max_and_flags_incomplete_dimensions(): void
    {
        ShippingRate::create([
            'courier' => 'JNE',
            'service' => 'REG',
            'province' => 'Sulawesi Selatan',
            'city_keyword' => null,
            'rate_per_kg' => 40000,
            'etd_min_days' => 4,
            'etd_max_days' => 7,
            'is_active' => true,
        ]);

        ShippingSetting::current()->update(['use_volumetric' => true]);

        $product = Product::factory()->create(['name' => 'Hugging Pillow']);
        $bulky = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'XL',
            'price' => 320000,
            'stock' => 10,
            'pack_weight_g' => 1200,
            'pack_length_cm' => 50,
            'pack_width_cm' => 40,
            'pack_height_cm' => 30, // 10 kg > 1.2 kg
        ]);

        $heavy = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'L',
            'price' => 240000,
            'stock' => 10,
            'pack_weight_g' => 3000,
            'pack_length_cm' => 20,
            'pack_width_cm' => 20,
            'pack_height_cm' => 10, // 0.667 kg < 3 kg
        ]);

        $noDims = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'S',
            'price' => 150000,
            'stock' => 10,
            'pack_weight_g' => 400,
            'pack_length_cm' => null,
            'pack_width_cm' => null,
            'pack_height_cm' => null,
        ]);

        $shipping = app(ShippingService::class);

        $bulkyResult = $shipping->calculate([['variant' => $bulky, 'qty' => 1]], 'Sulawesi Selatan', 'Makassar');
        $this->assertTrue($bulkyResult['volumetric_used']);
        $this->assertFalse($bulkyResult['volumetric_incomplete']);
        $this->assertSame(10, $bulkyResult['chargeable_kg']);
        $this->assertSame(400000, $bulkyResult['shipping_cost']);

        $heavyResult = $shipping->calculate([['variant' => $heavy, 'qty' => 1]], 'Sulawesi Selatan', 'Makassar');
        $this->assertFalse($heavyResult['volumetric_used']);
        $this->assertSame(3, $heavyResult['chargeable_kg']);
        $this->assertSame(120000, $heavyResult['shipping_cost']);

        $incompleteResult = $shipping->calculate([['variant' => $noDims, 'qty' => 1]], 'Sulawesi Selatan', 'Makassar');
        $this->assertTrue($incompleteResult['volumetric_incomplete']);
        $this->assertSame(1, $incompleteResult['chargeable_kg']);
    }

    public function test_rounding_tolerance_minimum_1kg_multi_item_max_kg_city_priority_and_multiple_services(): void
    {
        ShippingRate::create([
            'courier' => 'JNE',
            'service' => 'REG',
            'province' => 'Jawa Barat',
            'city_keyword' => null,
            'rate_per_kg' => 18000,
            'etd_min_days' => 2,
            'etd_max_days' => 3,
            'is_active' => true,
        ]);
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
        ShippingRate::create([
            'courier' => 'JNE',
            'service' => 'REG',
            'province' => 'Jawa Barat',
            'city_keyword' => 'bekasi timur',
            'rate_per_kg' => 9500,
            'etd_min_days' => 1,
            'etd_max_days' => 1,
            'is_active' => true,
        ]);
        ShippingRate::create([
            'courier' => 'JNE',
            'service' => 'YES',
            'province' => 'Jawa Barat',
            'city_keyword' => null,
            'rate_per_kg' => 30000,
            'etd_min_days' => 1,
            'etd_max_days' => 1,
            'is_active' => true,
        ]);
        ShippingRate::create([
            'courier' => 'JNE',
            'service' => 'OKE',
            'province' => 'Jawa Barat',
            'city_keyword' => null,
            'rate_per_kg' => 12000,
            'is_active' => false, // inactive ignored
        ]);

        $product = Product::factory()->create(['name' => 'Hugging Pillow']);
        $v1300 = ProductVariant::factory()->create(['product_id' => $product->id, 'name' => 'M', 'pack_weight_g' => 1300]);
        $v10 = ProductVariant::factory()->create(['product_id' => $product->id, 'name' => 'XS', 'pack_weight_g' => 10]);

        $shipping = app(ShippingService::class);

        // Tolerance 0: 1300g -> 2 kg; 1310g -> 2 kg
        $this->assertSame(2, $shipping->calculate([['variant' => $v1300, 'qty' => 1]], 'Jawa Barat', 'Bandung')['chargeable_kg']);
        $this->assertSame(2, $shipping->calculate([['variant' => $v1300, 'qty' => 1], ['variant' => $v10, 'qty' => 1]], 'Jawa Barat', 'Bandung')['chargeable_kg']);

        // Tolerance 300: 1300g -> 1 kg; 1310g -> 2 kg
        ShippingSetting::current()->update(['rounding_tolerance_g' => 300]);
        $this->assertSame(1, $shipping->calculate([['variant' => $v1300, 'qty' => 1]], 'Jawa Barat', 'Bandung')['chargeable_kg']);
        $this->assertSame(2, $shipping->calculate([['variant' => $v1300, 'qty' => 1], ['variant' => $v10, 'qty' => 1]], 'Jawa Barat', 'Bandung')['chargeable_kg']);

        // Minimum 1 kg
        $this->assertSame(1, $shipping->calculate([['variant' => $v10, 'qty' => 1]], 'Jawa Barat', 'Bandung')['chargeable_kg']);

        // Longest city_keyword wins ("bekasi timur" > "bekasi" > null) & multiple active services returned
        $bekasiTimur = $shipping->calculate([['variant' => $v10, 'qty' => 1]], 'Jawa Barat', 'Kota Bekasi Timur');
        $this->assertSame(9500, $bekasiTimur['rate_per_kg']);
        $this->assertCount(2, $bekasiTimur['options']); // REG + YES (OKE inactive ignored)

        // Exceeds max_chargeable_kg
        ShippingSetting::current()->update(['max_chargeable_kg' => 5]);
        $this->expectException(DomainException::class);
        $shipping->calculate([['variant' => $v1300, 'qty' => 5]], 'Jawa Barat', 'Bandung');
    }

    public function test_handling_fee_and_free_shipping_min(): void
    {
        ShippingRate::create([
            'courier' => 'JNE',
            'service' => 'REG',
            'province' => 'DKI Jakarta',
            'city_keyword' => null,
            'rate_per_kg' => 10000,
            'etd_min_days' => 1,
            'etd_max_days' => 2,
            'is_active' => true,
        ]);

        ShippingSetting::current()->update([
            'handling_fee' => 2500,
            'free_shipping_min' => 500000,
        ]);

        $product = Product::factory()->create(['name' => 'Hugging Pillow']);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'name' => 'M', 'pack_weight_g' => 1200]);

        $shipping = app(ShippingService::class);

        $paid = $shipping->calculate([['variant' => $variant, 'qty' => 1]], 'DKI Jakarta', 'Jakarta', 300000);
        $this->assertFalse($paid['free_shipping_applied']);
        $this->assertSame(22500, $paid['shipping_cost']); // 2*10000 + 2500

        $free = $shipping->calculate([['variant' => $variant, 'qty' => 1]], 'DKI Jakarta', 'Jakarta', 500000);
        $this->assertTrue($free['free_shipping_applied']);
        $this->assertSame(2500, $free['shipping_cost']); // rate waived, handling_fee stays
    }

    public function test_checkout_rejects_variant_without_weight_and_sets_midtrans_gross_amount(): void
    {
        ShippingRate::create([
            'courier' => 'JNE',
            'service' => 'REG',
            'province' => 'Sumatera Utara',
            'city_keyword' => null,
            'rate_per_kg' => 28000,
            'etd_min_days' => 3,
            'etd_max_days' => 5,
            'is_active' => true,
        ]);

        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Hugging Pillow']);
        $incomplete = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'XXL',
            'price' => 350000,
            'stock' => 5,
            'pack_weight_g' => null,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->from('/checkout')
            ->withSession(['cart_v2' => [$incomplete->id => 1]])
            ->post('/checkout', [
                'recipient_name' => 'Ibu Maya',
                'shipping_province' => 'Sumatera Utara',
                'shipping_city' => 'Medan',
                'address' => 'Medan',
                'payment_method' => 'qris',
            ])
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('orders', 0);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => 190000,
            'stock' => 10,
            'pack_weight_g' => 650,
        ]);

        // 2 * 650g = 1300g -> 2 kg * 28000 = 56000; subtotal = 380000; total = 436000
        $this->mock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldReceive('charge')
                ->once()
                ->withArgs(fn (Order $order, string $method) => (int) $order->subtotal === 380000
                    && (int) $order->shipping_cost === 56000
                    && (int) $order->total === 436000)
                ->andReturn([
                    'payment_reference' => 'KAEGGIE-SHIP-1',
                    'transaction_id' => 'trx-ship-1',
                    'payment_type' => 'qris',
                    'qris_url' => 'https://api.sandbox.midtrans.com/v2/qris/ship.png',
                    'qr_string' => null,
                    'va_number' => null,
                    'biller_code' => null,
                    'bill_key' => null,
                    'expiry_time' => now()->addMinutes(15)->format('Y-m-d H:i:s'),
                ]);
        });

        $this->actingAs($user)
            ->withSession(['cart_v2' => [$variant->id => 2]])
            ->post('/checkout', [
                'recipient_name' => 'Bunda Sari',
                'shipping_province' => 'Sumatera Utara',
                'shipping_city' => 'Medan',
                'address' => 'Jl. Sudirman No. 1',
                'payment_method' => 'qris',
            ])
            ->assertRedirect();

        $order = Order::where('payment_reference', 'KAEGGIE-SHIP-1')->firstOrFail();
        $this->assertSame(380000, (int) $order->subtotal);
        $this->assertSame(56000, (int) $order->shipping_cost);
        $this->assertSame(436000, (int) $order->total);
        $this->assertSame(2, (int) $order->shipping_chargeable_kg);
    }

    public function test_shipping_quote_uses_session_cart_ignores_fake_weight_and_requires_auth(): void
    {
        ShippingRate::create([
            'courier' => 'JNE',
            'service' => 'REG',
            'province' => 'Jawa Barat',
            'city_keyword' => null,
            'rate_per_kg' => 18000,
            'etd_min_days' => 2,
            'etd_max_days' => 3,
            'is_active' => true,
        ]);

        // Guest rejected
        $this->postJson(route('shipping.quote'), [
            'shipping_province' => 'Jawa Barat',
            'shipping_city' => 'Bandung',
        ])->assertStatus(401);

        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Hugging Pillow']);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => 190000,
            'stock' => 10,
            'pack_weight_g' => 1200,
        ]);

        // Send fake weight/shipping_cost -> server ignores them and uses cart_v2
        $this->actingAs($user)
            ->withSession(['cart_v2' => [$variant->id => 1]])
            ->postJson(route('shipping.quote'), [
                'shipping_province' => 'Jawa Barat',
                'shipping_city' => 'Bandung',
                'weight_g' => 1,
                'shipping_cost' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('selected.actual_weight_g', 1200)
            ->assertJsonPath('selected.chargeable_kg', 2)
            ->assertJsonPath('selected.shipping_cost', 36000)
            ->assertJsonPath('subtotal', 190000)
            ->assertJsonPath('total', 226000);
    }

    public function test_shipping_quote_is_rate_limited_to_30_per_minute(): void
    {
        ShippingRate::create([
            'courier' => 'JNE',
            'service' => 'REG',
            'province' => 'DKI Jakarta',
            'city_keyword' => null,
            'rate_per_kg' => 10000,
            'etd_min_days' => 1,
            'etd_max_days' => 2,
            'is_active' => true,
        ]);

        $user = User::factory()->create();
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 100000,
            'stock' => 10,
            'pack_weight_g' => 500,
        ]);

        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($user)
                ->withSession(['cart_v2' => [$variant->id => 1]])
                ->postJson(route('shipping.quote'), [
                    'shipping_province' => 'DKI Jakarta',
                    'shipping_city' => 'Jakarta',
                ])
                ->assertOk();
        }

        $this->actingAs($user)
            ->withSession(['cart_v2' => [$variant->id => 1]])
            ->postJson(route('shipping.quote'), [
                'shipping_province' => 'DKI Jakarta',
                'shipping_city' => 'Jakarta',
            ])
            ->assertStatus(429);
    }

    public function test_checkout_blocks_destination_without_rate_and_ignores_fake_shipping_cost(): void
    {
        ShippingRate::create([
            'courier' => 'JNE',
            'service' => 'REG',
            'province' => 'DKI Jakarta',
            'city_keyword' => null,
            'rate_per_kg' => 10000,
            'etd_min_days' => 1,
            'etd_max_days' => 2,
            'is_active' => true,
        ]);

        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Hugging Pillow']);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => 200000,
            'stock' => 5,
            'pack_weight_g' => 1500,
        ]);

        // Destination without rate -> blocked, no order, stock untouched
        $this->actingAs($user)
            ->from('/checkout')
            ->withSession(['cart_v2' => [$variant->id => 1]])
            ->post('/checkout', [
                'recipient_name' => 'Ibu Rina',
                'shipping_province' => 'Papua',
                'shipping_city' => 'Jayapura',
                'address' => 'Jayapura',
                'payment_method' => 'qris',
            ])
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(5, $variant->fresh()->stock);

        // Fake shipping_cost=1 from request ignored; server calculates 2 kg * 10000 = 20000
        $this->mock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldReceive('charge')
                ->once()
                ->withArgs(fn (Order $order, string $method) => (int) $order->shipping_cost === 20000 && (int) $order->total === 220000)
                ->andReturn([
                    'payment_reference' => 'KAEGGIE-FAKE-1',
                    'transaction_id' => 'trx-fake-1',
                    'payment_type' => 'qris',
                    'qris_url' => 'https://api.sandbox.midtrans.com/v2/qris/fake.png',
                    'qr_string' => null,
                    'va_number' => null,
                    'biller_code' => null,
                    'bill_key' => null,
                    'expiry_time' => now()->addMinutes(15)->format('Y-m-d H:i:s'),
                ]);
        });

        $this->actingAs($user)
            ->withSession(['cart_v2' => [$variant->id => 1]])
            ->post('/checkout', [
                'recipient_name' => 'Ibu Rina',
                'shipping_province' => 'DKI Jakarta',
                'shipping_city' => 'Jakarta',
                'address' => 'Jakarta',
                'payment_method' => 'qris',
                'shipping_cost' => 1,
                'total' => 100,
            ])
            ->assertRedirect();

        $order = Order::where('payment_reference', 'KAEGGIE-FAKE-1')->firstOrFail();
        $this->assertSame(20000, (int) $order->shipping_cost);
        $this->assertSame(220000, (int) $order->total);

        // Verify order receipt & admin order view render shipping details
        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Berat paket 1,50 kg')
            ->assertSee('Ditagih 2 kg')
            ->assertSee('Est. 1-2 hari');
    }
}
