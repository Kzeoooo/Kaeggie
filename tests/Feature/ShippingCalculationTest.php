<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\ShippingService;
use Database\Seeders\ShippingZoneSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class ShippingCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_jne_shipping_calculates_minimum_1kg_rounding_volumetric_and_jabodetabek_vs_outer_island(): void
    {
        $this->seed(ShippingZoneSeeder::class);
        $shipping = app(ShippingService::class);

        $product = Product::factory()->create(['name' => 'Hugging Pillow']);

        // 350g actual, 24x16x6/6000 = 0.384kg volumetric -> ceil(0.384) = 1 kg minimum
        $small = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'S',
            'price' => 150000,
            'stock' => 10,
            'pack_weight_g' => 350,
            'pack_length_cm' => 24,
            'pack_width_cm' => 16,
            'pack_height_cm' => 6,
        ]);

        // Bekasi in Jawa Barat should resolve to Jabodetabek (Rp10.000/kg)
        $jabodetabekResult = $shipping->calculate([['variant' => $small, 'qty' => 1]], 'Jawa Barat', 'Kota Bekasi');
        $this->assertSame('jabodetabek', $jabodetabekResult['zone']->slug);
        $this->assertSame(1, $jabodetabekResult['chargeable_kg']);
        $this->assertSame(10000, $jabodetabekResult['shipping_cost']);

        // Bandung in Jawa Barat should resolve to Jawa & Bali (Rp18.000/kg)
        $bandungResult = $shipping->calculate([['variant' => $small, 'qty' => 1]], 'Jawa Barat', 'Kota Bandung');
        $this->assertSame('jawa-bali', $bandungResult['zone']->slug);
        $this->assertSame(18000, $bandungResult['shipping_cost']);

        // Volumetric larger than actual weight: 50x40x30 / 6000 = 10 kg (actual only 1.2 kg)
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

        $sulawesiResult = $shipping->calculate([['variant' => $bulky, 'qty' => 1]], 'Sulawesi Selatan', 'Makassar');
        $this->assertSame('sulawesi', $sulawesiResult['zone']->slug);
        $this->assertSame(10, $sulawesiResult['chargeable_kg']);
        $this->assertSame(400000, $sulawesiResult['shipping_cost']);

        // Rounding up fractional kg: 1100g actual -> ceil(1.1) = 2 kg
        $fractional = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'L',
            'price' => 240000,
            'stock' => 10,
            'pack_weight_g' => 1100,
            'pack_length_cm' => 20,
            'pack_width_cm' => 20,
            'pack_height_cm' => 10, // 0.667 kg volumetric
        ]);

        $timurResult = $shipping->calculate([['variant' => $fractional, 'qty' => 1]], 'Papua', 'Jayapura');
        $this->assertSame('indonesia-timur', $timurResult['zone']->slug);
        $this->assertSame(2, $timurResult['chargeable_kg']);
        $this->assertSame(110000, $timurResult['shipping_cost']);
    }

    public function test_checkout_rejects_variant_without_weight_or_dimensions(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Hugging Pillow']);
        $incomplete = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'XXL',
            'price' => 350000,
            'stock' => 5,
            'pack_weight_g' => null,
            'pack_length_cm' => null,
            'pack_width_cm' => null,
            'pack_height_cm' => null,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->from('/checkout')
            ->withSession(['cart_v2' => [$incomplete->id => 1]])
            ->post('/checkout', [
                'recipient_name' => 'Ibu Maya',
                'shipping_province' => 'DKI Jakarta',
                'shipping_city' => 'Jakarta Selatan',
                'address' => 'Jakarta',
                'payment_method' => 'qris',
            ])
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(5, $incomplete->fresh()->stock);
    }

    public function test_checkout_sets_midtrans_and_payment_gross_amount_to_subtotal_plus_shipping(): void
    {
        $this->seed(ShippingZoneSeeder::class);
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Hugging Pillow']);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => 190000,
            'stock' => 10,
            'pack_weight_g' => 500,
            'pack_length_cm' => 28,
            'pack_width_cm' => 20,
            'pack_height_cm' => 8,
        ]);

        // 2 items: actual 1000g, vol 2 * (4480/6000) = 1.493 kg -> ceil = 2 kg
        // Sumatera Rp28.000/kg * 2 = Rp56.000; subtotal = 380.000; total = 436.000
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
                'recipient_name' => 'Ibu Rina',
                'shipping_province' => 'Sumatera Utara',
                'shipping_city' => 'Medan',
                'address' => 'Jl. Sudirman No. 1',
                'payment_method' => 'qris',
            ])
            ->assertRedirect();

        $order = Order::where('payment_reference', 'KAEGGIE-SHIP-1')->firstOrFail();
        $this->assertSame(380000, $order->subtotal);
        $this->assertSame(56000, $order->shipping_cost);
        $this->assertSame(436000, (int) $order->total);
        $this->assertSame(2, $order->shipping_chargeable_kg);
        $this->assertSame('JNE', $order->shipping_courier);
        $this->assertSame('REG', $order->shipping_service);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'gross_amount' => 436000,
        ]);
    }
}
