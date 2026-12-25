<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PromoEvent;
use App\Models\PromoEventPrice;
use App\Models\SizePreset;
use App\Models\User;
use App\Services\BiteshipService;
use App\Services\MidtransService;
use App\Services\PromoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class PromoEventTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function createCustomer(): User
    {
        return User::factory()->create(['role' => 'user']);
    }

    private function createProductWithPresetVariants(): array
    {
        $category = Category::create(['name' => 'Bantal', 'slug' => 'bantal']);
        $presetS = SizePreset::updateOrCreate(['code' => 'S'], [
            'name' => 'S', 'pack_weight_g' => 400, 'is_provisional' => false, 'sort_order' => 1, 'is_active' => true,
        ]);
        $presetM = SizePreset::updateOrCreate(['code' => 'M'], [
            'name' => 'M', 'pack_weight_g' => 650, 'is_provisional' => false, 'sort_order' => 2, 'is_active' => true,
        ]);
        $presetL = SizePreset::updateOrCreate(['code' => 'L'], [
            'name' => 'L', 'pack_weight_g' => 900, 'is_provisional' => false, 'sort_order' => 3, 'is_active' => true,
        ]);

        $product = Product::create([
            'name' => 'Hugging Pillow',
            'slug' => 'hugging-pillow',
            'description' => 'Bantal nyaman',
            'category_id' => $category->id,
            'price' => 150000,
            'stock' => 20,
        ]);

        $vS = ProductVariant::create([
            'product_id' => $product->id, 'size_preset_id' => $presetS->id, 'name' => 'S', 'price' => 150000, 'stock' => 10, 'is_active' => true,
        ]);
        $vM = ProductVariant::create([
            'product_id' => $product->id, 'size_preset_id' => $presetM->id, 'name' => 'M', 'price' => 200000, 'stock' => 10, 'is_active' => true,
        ]);
        $vL = ProductVariant::create([
            'product_id' => $product->id, 'size_preset_id' => $presetL->id, 'name' => 'L', 'price' => 250000, 'stock' => 10, 'is_active' => true,
        ]);

        return compact('product', 'presetS', 'presetM', 'presetL', 'vS', 'vM', 'vL');
    }

    public function test_admin_can_crud_and_toggle_promo_events_and_customer_gets_403(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer();
        $data = $this->createProductWithPresetVariants();

        $this->actingAs($customer)
            ->get(route('admin.promo-events.index'))
            ->assertForbidden();

        // Create Pay 1 Get 3 event
        $this->actingAs($admin)
            ->post(route('admin.promo-events.store'), [
                'name' => 'Event Pay 1 Get 3',
                'type' => PromoEvent::TYPE_PAY1GET3,
                'description' => 'Beli paket 3 pcs lebih hemat.',
                'is_active' => 0,
                'prices' => [
                    $data['presetS']->id => 225000,
                    $data['presetM']->id => 450000,
                ],
            ])
            ->assertRedirect(route('admin.promo-events.index'));

        $event = PromoEvent::firstOrFail();
        $this->assertFalse($event->is_active);
        $this->assertDatabaseHas('promo_event_prices', [
            'promo_event_id' => $event->id,
            'size_preset_id' => $data['presetS']->id,
            'bundle_price' => 225000,
        ]);

        // Inactive event should NOT appear on customer dashboard
        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Event Pay 1 Get 3');

        // Toggle ON -> appears on dashboard & products
        $this->actingAs($admin)
            ->patch(route('admin.promo-events.toggle', $event))
            ->assertRedirect();

        $event->refresh();
        $this->assertTrue($event->is_active);

        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Event Pay 1 Get 3')
            ->assertSee('Pay 1 Get 3');

        $this->actingAs($customer)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Pay 1 Get 3');
    }

    public function test_promo_service_calculates_pay1get3_same_size_and_mix_size_and_discounts(): void
    {
        $data = $this->createProductWithPresetVariants();
        $service = app(PromoService::class);

        $pay1get3 = PromoEvent::create([
            'name' => 'Pay 1 Get 3 Spesial',
            'slug' => 'pay1get3-spesial',
            'type' => PromoEvent::TYPE_PAY1GET3,
            'is_active' => true,
        ]);
        PromoEventPrice::create(['promo_event_id' => $pay1get3->id, 'size_preset_id' => $data['presetS']->id, 'bundle_price' => 225000]);
        PromoEventPrice::create(['promo_event_id' => $pay1get3->id, 'size_preset_id' => $data['presetM']->id, 'bundle_price' => 450000]);
        PromoEventPrice::create(['promo_event_id' => $pay1get3->id, 'size_preset_id' => $data['presetL']->id, 'bundle_price' => 540000]);

        // Case 1: 3 pcs M (same size) => exact bundle price 450.000 (normal 600.000, discount 150.000)
        $sameSizeItems = [
            ['variant' => $data['vM'], 'qty' => 3, 'unit_price' => 200000, 'line_total' => 600000],
        ];
        $res1 = $service->calculate($sameSizeItems, $pay1get3, 600000);
        $this->assertSame(450000, $res1['promo_subtotal']);
        $this->assertSame(150000, $res1['discount_amount']);

        // Case 2: Mix size 1 S + 1 M + 1 L => 75.000 + 150.000 + 180.000 = 405.000 (normal 600.000, discount 195.000)
        $mixItems = [
            ['variant' => $data['vS'], 'qty' => 1, 'unit_price' => 150000, 'line_total' => 150000],
            ['variant' => $data['vM'], 'qty' => 1, 'unit_price' => 200000, 'line_total' => 200000],
            ['variant' => $data['vL'], 'qty' => 1, 'unit_price' => 250000, 'line_total' => 250000],
        ];
        $res2 = $service->calculate($mixItems, $pay1get3, 600000);
        $this->assertTrue($res2['eligible']);
        $this->assertSame(405000, $res2['promo_subtotal']);
        $this->assertSame(195000, $res2['discount_amount']);

        // Case 2b: Under 3 pcs (e.g. 2 pcs) => NOT eligible, discount 0
        $twoItems = [
            ['variant' => $data['vM'], 'qty' => 2, 'unit_price' => 200000, 'line_total' => 400000],
        ];
        $resUnder = $service->calculate($twoItems, $pay1get3, 400000);
        $this->assertFalse($resUnder['eligible']);
        $this->assertSame(0, $resUnder['discount_amount']);
        $this->assertSame(400000, $resUnder['promo_subtotal']);

        // Case 3: Unit Promo 10%
        $unitPromo = PromoEvent::create([
            'name' => 'Diskon 10%',
            'slug' => 'diskon-10',
            'type' => PromoEvent::TYPE_UNIT_PROMO,
            'discount_type' => 'percent',
            'discount_value' => 10,
            'is_active' => true,
        ]);
        $res3 = $service->calculate($sameSizeItems, $unitPromo, 600000);
        $this->assertSame(60000, $res3['discount_amount']);
        $this->assertSame(540000, $res3['promo_subtotal']);
    }

    public function test_trade_in_checkout_requires_photo_applies_discount_and_admin_can_verify(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = $this->createAdmin();
        $customer = $this->createCustomer();
        $otherUser = $this->createCustomer();
        $data = $this->createProductWithPresetVariants();

        $tradeIn = PromoEvent::create([
            'name' => 'Trade-In Bantal Lama',
            'slug' => 'trade-in-bantal-lama',
            'type' => PromoEvent::TYPE_TRADE_IN,
            'discount_type' => 'fixed',
            'discount_value' => 50000,
            'is_active' => true,
        ]);

        $biteship = Mockery::mock(BiteshipService::class);
        $biteship->shouldReceive('jneRates')->andReturn([
            [
                'courier_name' => 'JNE',
                'service_code' => 'reg',
                'service_name' => 'JNE REG',
                'price' => 15000,
                'etd' => '2-3 hari',
            ],
        ]);
        $this->app->instance(BiteshipService::class, $biteship);

        $midtrans = Mockery::mock(MidtransService::class);
        $midtrans->shouldReceive('charge')->once()->andReturnUsing(function (Order $order) {
            // Subtotal 200.000 - Diskon 50.000 + Ongkir 15.000 = 165.000
            $this->assertSame(165000, $order->total);

            return [
                'payment_reference' => 'KAEGGIE-TRADEIN-1',
                'transaction_id' => 'txn-1',
                'payment_type' => 'qris',
                'qris_url' => 'https://example.com/qr.png',
                'qr_string' => null,
                'va_number' => null,
                'biller_code' => null,
                'bill_key' => null,
                'expiry_time' => now()->addHour()->toIso8601String(),
                'raw_response' => [],
            ];
        });
        $this->app->instance(MidtransService::class, $midtrans);

        $cart = [$data['vM']->id => 1]; // 200.000

        // Missing photo -> validation error
        $this->actingAs($customer)
            ->withSession(['cart_v2' => $cart])
            ->post(route('checkout.store'), [
                'recipient_name' => 'Budi',
                'phone' => '08123456789',
                'destination_area_id' => 'AREA-1',
                'destination_area_name' => 'Cakung, Jakarta Timur',
                'shipping_service' => 'reg',
                'address' => 'Jl. Test No. 1',
                'payment_method' => 'qris',
                'promo_event_id' => $tradeIn->id,
            ])
            ->assertSessionHasErrors('trade_in_image');

        // Checkout fails after upload (invalid shipping service) -> uploaded file must be deleted (no orphan)
        $orphanPhoto = UploadedFile::fake()->image('orphan.jpg', 400, 400);
        $this->actingAs($customer)
            ->withSession(['cart_v2' => $cart])
            ->post(route('checkout.store'), [
                'recipient_name' => 'Budi',
                'phone' => '08123456789',
                'destination_area_id' => 'AREA-1',
                'destination_area_name' => 'Cakung, Jakarta Timur',
                'shipping_service' => 'invalid_service',
                'address' => 'Jl. Test No. 1',
                'payment_method' => 'qris',
                'promo_event_id' => $tradeIn->id,
                'trade_in_image' => $orphanPhoto,
            ])
            ->assertRedirect();
        $this->assertEmpty(Storage::disk('local')->allFiles('trade-ins'));

        // With photo -> succeeds and stores on PRIVATE disk (local), NOT public
        $photo = UploadedFile::fake()->image('bantal-lama.jpg', 600, 600);
        $this->actingAs($customer)
            ->withSession(['cart_v2' => $cart])
            ->post(route('checkout.store'), [
                'recipient_name' => 'Budi',
                'phone' => '08123456789',
                'destination_area_id' => 'AREA-1',
                'destination_area_name' => 'Cakung, Jakarta Timur',
                'shipping_service' => 'reg',
                'address' => 'Jl. Test No. 1',
                'payment_method' => 'qris',
                'promo_event_id' => $tradeIn->id,
                'trade_in_image' => $photo,
            ])
            ->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(200000, $order->subtotal);
        $this->assertSame(50000, $order->discount_amount);
        $this->assertSame(165000, $order->total);
        $this->assertSame('pending', $order->trade_in_status);
        $this->assertNotNull($order->trade_in_image_path);
        Storage::disk('local')->assertExists($order->trade_in_image_path);
        Storage::disk('public')->assertMissing($order->trade_in_image_path);

        // Access control on private trade-in image route
        $imageUrl = route('orders.tradeInImage', $order);
        auth()->logout();
        $this->get($imageUrl)->assertRedirect('/login');
        $this->actingAs($otherUser)->get($imageUrl)->assertForbidden();
        $this->actingAs($customer)->get($imageUrl)->assertOk();
        $this->actingAs($admin)->get($imageUrl)->assertOk();

        // Admin approves trade-in photo
        $this->actingAs($admin)
            ->patch(route('admin.orders.updateTradeInStatus', $order), [
                'trade_in_status' => 'approved',
                'trade_in_notes' => 'Foto sesuai syarat.',
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('approved', $order->trade_in_status);
        $this->assertSame('Foto sesuai syarat.', $order->trade_in_notes);

        // Admin order detail page shows trade-in section with private route URL
        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Promo Event')
            ->assertSee('Trade-In Bantal Lama')
            ->assertSee($imageUrl);
    }
}
