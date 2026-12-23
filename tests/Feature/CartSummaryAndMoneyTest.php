<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CartSummary;
use App\Services\MidtransService;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use Tests\TestCase;

class CartSummaryAndMoneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_money_idr_formats_integer_rupiah(): void
    {
        $this->assertSame('Rp 0', Money::idr(0));
        $this->assertSame('Rp 150.000', Money::idr(150000));
        $this->assertSame('Rp 1.250.500', Money::idr(1250500.4));
    }

    public function test_cart_summary_handles_two_variants_weights_and_removes_invalid_entries(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'name' => 'Hugging Pillow']);

        $vS = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'S',
            'price' => 150000,
            'stock' => 5,
            'pack_weight_g' => 400,
            'is_active' => true,
        ]);
        $vM = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => 200000,
            'stock' => 10,
            'pack_weight_g' => 650,
            'is_active' => true,
        ]);
        $vInactive = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'OLD',
            'price' => 99000,
            'stock' => 5,
            'pack_weight_g' => 300,
            'is_active' => false,
        ]);

        $summary = app(CartSummary::class)->build([
            $vS->id => 2,
            $vM->id => 1,
            $vInactive->id => 3,
            999999 => 1,
        ]);

        $this->assertCount(2, $summary['items']);
        $this->assertSame(500000, $summary['subtotal']);
        $this->assertSame(3, $summary['total_qty']);
        $this->assertSame(1450, $summary['total_weight_g']); // 2*400 + 1*650
        $this->assertCount(2, $summary['removed']);

        // Nav badge matches total_qty (3), NOT raw session sum (7)
        $user = User::factory()->create();
        $this->actingAs($user)
            ->withSession([
                'cart_v2' => [
                    $vS->id => 2,
                    $vM->id => 1,
                    $vInactive->id => 3,
                    999999 => 1,
                ],
                'currency' => 'USD',
            ])
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Rp 500.000')
            ->assertSee('Pembayaran dalam IDR')
            ->assertSee('Beberapa barang di keranjang disesuaikan')
            ->assertSeeInOrder(['data-cart-count', '3'], false);
    }

    public function test_subtotal_matches_across_cart_checkout_order_and_snapshot_is_immutable(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'name' => 'Hugging Pillow']);
        $vS = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'S',
            'price' => 150000,
            'stock' => 10,
            'pack_weight_g' => 400,
        ]);
        $vM = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => 200000,
            'stock' => 10,
            'pack_weight_g' => 650,
        ]);

        // Add & update qty: 1*150k + 2*200k = 550k; weight = 400 + 1300 = 1700g -> 2 kg * 10k = 20k; gross = 570k
        $cart = [$vS->id => 1, $vM->id => 2];

        $this->actingAs($user)
            ->withSession(['cart_v2' => $cart])
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Rp 550.000')
            ->assertSee('Pembayaran dalam IDR');

        $this->actingAs($user)
            ->withSession(['cart_v2' => $cart])
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('Rp 550.000')
            ->assertSee('Pembayaran dalam IDR');

        $this->mock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldReceive('charge')
                ->once()
                ->withArgs(fn (Order $order, string $method) => (int) $order->subtotal === 550000
                    && (int) $order->shipping_cost === 20000
                    && (int) $order->total === 570000)
                ->andReturn([
                    'payment_reference' => 'KAEGGIE-SUM-1',
                    'transaction_id' => 'trx-sum-1',
                    'payment_type' => 'qris',
                    'qris_url' => 'https://api.sandbox.midtrans.com/v2/qris/sum.png',
                    'qr_string' => null,
                    'va_number' => null,
                    'biller_code' => null,
                    'bill_key' => null,
                    'expiry_time' => now()->addMinutes(15)->format('Y-m-d H:i:s'),
                ]);
        });

        Cache::flush();
        config([
            'services.biteship.key' => 'test-biteship-key',
            'services.biteship.base_url' => 'https://api.biteship.com',
            'services.biteship.origin_area_id' => 'ORIGIN-1',
            'services.biteship.couriers' => 'jne',
        ]);
        Http::fake([
            'https://api.biteship.com/v1/rates/couriers' => Http::response([
                'success' => true,
                'pricing' => [
                    [
                        'courier_code' => 'jne',
                        'courier_name' => 'JNE',
                        'courier_service_code' => 'reg',
                        'courier_service_name' => 'Reguler',
                        'duration' => '1 - 2 days',
                        'price' => 20000,
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->withSession(['cart_v2' => $cart])
            ->post('/checkout', [
                'recipient_name' => 'Bunda Lisa',
                'destination_area_id' => 'DEST-JKT-1',
                'destination_area_name' => 'Jakarta Selatan',
                'shipping_service' => 'reg',
                'address' => 'Jakarta',
                'payment_method' => 'qris',
            ])
            ->assertRedirect();

        $order = Order::where('payment_reference', 'KAEGGIE-SUM-1')->firstOrFail();

        // Change variant price AFTER checkout -> order receipt snapshot must remain unchanged
        $vS->update(['price' => 999000]);
        $vM->update(['price' => 888000]);

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Rp 150.000')
            ->assertSee('Rp 200.000')
            ->assertSee('Rp 550.000')
            ->assertSee('Rp 570.000')
            ->assertSee('Pembayaran dalam IDR')
            ->assertDontSee('Rp 999.000')
            ->assertDontSee('Rp 888.000');
    }
}
