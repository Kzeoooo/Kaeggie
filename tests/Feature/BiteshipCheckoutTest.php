<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use Tests\TestCase;

class BiteshipCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config([
            'services.biteship.key' => 'test-biteship-key',
            'services.biteship.base_url' => 'https://api.biteship.com',
            'services.biteship.origin_area_id' => 'ORIGIN-1',
            'services.biteship.couriers' => 'jne',
        ]);
    }

    private function makeVariant(int $price = 200000, int $stock = 5, int $weightG = 650): ProductVariant
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'name' => 'Hugging Pillow']);

        return ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => $price,
            'stock' => $stock,
            'pack_weight_g' => $weightG,
        ]);
    }

    public function test_shipping_areas_and_rates_endpoints_ignore_fake_weight_and_enforce_auth(): void
    {
        Http::fake([
            'https://api.biteship.com/v1/maps/areas*' => Http::response([
                'success' => true,
                'areas' => [['id' => 'DEST-1', 'name' => 'Cakung, Jakarta Timur', 'postal_code' => 13910]],
            ], 200),
            'https://api.biteship.com/v1/rates/couriers' => Http::response([
                'success' => true,
                'pricing' => [[
                    'courier_code' => 'jne',
                    'courier_name' => 'JNE',
                    'courier_service_code' => 'reg',
                    'courier_service_name' => 'Reguler',
                    'duration' => '1 - 2 days',
                    'price' => 15000,
                ]],
            ], 200),
        ]);

        $this->getJson(route('shipping.areas', ['q' => 'Cakung']))->assertStatus(401);
        $this->postJson(route('shipping.rates'), ['area_id' => 'DEST-1'])->assertStatus(401);

        $user = User::factory()->create();
        $variant = $this->makeVariant(200000, 5, 650);

        $this->actingAs($user)
            ->getJson(route('shipping.areas', ['q' => 'Cakung']))
            ->assertOk()
            ->assertJsonPath('areas.0.id', 'DEST-1');

        $this->actingAs($user)
            ->withSession(['cart_v2' => [$variant->id => 2]])
            ->postJson(route('shipping.rates'), [
                'area_id' => 'DEST-1',
                'weight' => 1,
                'price' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('rates.0.price', 15000)
            ->assertJsonPath('total_weight_g', 1300)
            ->assertJsonPath('subtotal', 400000);

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), '/v1/rates/couriers')) {
                return false;
            }
            $item = $request->data()['items'][0] ?? [];

            return ($item['weight'] ?? null) === 650 && ($item['quantity'] ?? null) === 2;
        });
    }

    public function test_checkout_rejects_fake_service_and_blocks_on_api_failure_without_creating_order(): void
    {
        $user = User::factory()->create();
        $variant = $this->makeVariant(200000, 5, 650);

        Http::fake([
            'https://api.biteship.com/v1/rates/couriers' => Http::sequence()
                ->push([
                    'success' => true,
                    'pricing' => [[
                        'courier_code' => 'jne',
                        'courier_name' => 'JNE',
                        'courier_service_code' => 'reg',
                        'courier_service_name' => 'Reguler',
                        'duration' => '1 - 2 days',
                        'price' => 18000,
                    ]],
                ], 200)
                ->push(['error' => 'Down'], 500),
        ]);

        // Fake service rejected
        $this->actingAs($user)
            ->from('/checkout')
            ->withSession(['cart_v2' => [$variant->id => 1]])
            ->post('/checkout', [
                'recipient_name' => 'Ibu Rina',
                'destination_area_id' => 'DEST-1',
                'shipping_service' => 'fake_service',
                'address' => 'Jakarta',
                'payment_method' => 'qris',
            ])
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(5, $variant->fresh()->stock);

        // API 500 blocks checkout without order
        Cache::flush();

        $this->actingAs($user)
            ->from('/checkout')
            ->withSession(['cart_v2' => [$variant->id => 1]])
            ->post('/checkout', [
                'recipient_name' => 'Ibu Rina',
                'destination_area_id' => 'DEST-ERR',
                'shipping_service' => 'reg',
                'address' => 'Jakarta',
                'payment_method' => 'qris',
            ])
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(5, $variant->fresh()->stock);
    }

    public function test_checkout_sets_midtrans_gross_amount_and_change_payment_method_keeps_total(): void
    {
        $user = User::factory()->create();
        $variant = $this->makeVariant(200000, 5, 650);

        Http::fake([
            'https://api.biteship.com/v1/rates/couriers' => Http::response([
                'success' => true,
                'pricing' => [[
                    'courier_code' => 'jne',
                    'courier_name' => 'JNE',
                    'courier_service_code' => 'reg',
                    'courier_service_name' => 'Reguler',
                    'duration' => '1 - 2 days',
                    'price' => 22000,
                ]],
            ], 200),
        ]);

        $this->mock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldReceive('charge')
                ->once()
                ->withArgs(fn (Order $order, string $method) => (int) $order->subtotal === 400000
                    && (int) $order->shipping_cost === 22000
                    && (int) $order->total === 422000)
                ->andReturn([
                    'payment_reference' => 'KAEGGIE-BT-1',
                    'transaction_id' => 'trx-bt-1',
                    'payment_type' => 'qris',
                    'qris_url' => 'https://api.sandbox.midtrans.com/v2/qris/bt.png',
                    'qr_string' => null,
                    'va_number' => null,
                    'biller_code' => null,
                    'bill_key' => null,
                    'expiry_time' => now()->addMinutes(15)->format('Y-m-d H:i:s'),
                ]);

            $mock->shouldReceive('charge')
                ->once()
                ->withArgs(fn (Order $order, string $method) => $method === 'bca_va' && (int) $order->total === 422000)
                ->andReturn([
                    'payment_reference' => 'KAEGGIE-BT-2',
                    'transaction_id' => 'trx-bt-2',
                    'payment_type' => 'bank_transfer',
                    'qris_url' => null,
                    'qr_string' => null,
                    'va_number' => '1234567890',
                    'biller_code' => null,
                    'bill_key' => null,
                    'expiry_time' => now()->addDay()->format('Y-m-d H:i:s'),
                ]);

            $mock->shouldReceive('cancelTransaction')->once();
        });

        $this->actingAs($user)
            ->withSession(['cart_v2' => [$variant->id => 2]])
            ->post('/checkout', [
                'recipient_name' => 'Ibu Rina',
                'destination_area_id' => 'DEST-1',
                'destination_area_name' => 'Pesanggrahan, Jakarta Selatan',
                'destination_postal_code' => '12250',
                'shipping_service' => 'reg',
                'shipping_cost' => 1, // fake ignored
                'address' => 'Jl. Melati No. 1',
                'payment_method' => 'qris',
            ])
            ->assertRedirect();

        $order = Order::where('payment_reference', 'KAEGGIE-BT-1')->firstOrFail();
        $this->assertSame(422000, (int) $order->total);
        $this->assertSame('DEST-1', $order->destination_area_id);
        $this->assertSame('Reguler', $order->shipping_service_name);

        // Change payment method keeps total identical
        $this->actingAs($user)
            ->post(route('orders.changePaymentMethod', $order), ['payment_method' => 'bca_va'])
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(422000, (int) $order->fresh()->total);
    }
}
