<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class CheckoutAndPaymentTest extends TestCase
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
    }

    private function createSampleProduct(int $stock = 10): Product
    {
        $category = Category::create([
            'name' => 'Sleep Gear',
            'slug' => 'sleep-gear',
        ]);

        $product = Product::create([
            'name' => 'Magic Pillow',
            'slug' => 'magic-pillow',
            'description' => 'Bantal tidur ergonomis bayi & anak',
            'price' => 250000,
            'stock' => $stock,
            'category_id' => $category->id,
        ]);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => 250000,
            'stock' => $stock,
        ]);

        return $product->load('variants');
    }

    public function test_user_can_add_update_and_remove_cart_items(): void
    {
        $user = User::factory()->create();
        $product = $this->createSampleProduct();
        $variant = $product->variants->firstOrFail();

        $this->actingAs($user)
            ->withSession(['cart' => [$product->id => 9]])
            ->post('/cart/add', ['variant_id' => $variant->id, 'qty' => 2])
            ->assertRedirect();

        $this->assertNull(session('cart'));

        $this->actingAs($user)
            ->get('/cart')
            ->assertOk()
            ->assertSee('Magic Pillow')
            ->assertSee('M');

        $this->actingAs($user)
            ->post('/cart/update', ['variant_id' => $variant->id, 'qty' => 3])
            ->assertRedirect();

        $this->assertSame(3, session('cart_v2.' . $variant->id));

        $this->actingAs($user)
            ->post('/cart/remove', ['variant_id' => $variant->id])
            ->assertRedirect();

        $this->assertNull(session('cart_v2.' . $variant->id));
    }

    public function test_checkout_requires_payment_method(): void
    {
        $user = User::factory()->create();
        $product = $this->createSampleProduct();
        $variant = $product->variants->firstOrFail();

        $response = $this->actingAs($user)
            ->withSession(['cart_v2' => [$variant->id => 1]])
            ->post('/checkout', [
                'recipient_name' => 'Bunda Kaeggie',
                'destination_area_id' => 'DEST-JKT-1',
                'destination_area_name' => 'Jakarta Selatan',
                'shipping_service' => 'reg',
                'address' => 'Jl. Melati No. 10, Jakarta',
                'phone' => '081234567890',
            ]);

        $response->assertSessionHasErrors('payment_method');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_with_qris_creates_order_and_redirects_to_payment_page(): void
    {
        $user = User::factory()->create();
        $product = $this->createSampleProduct();
        $variant = $product->variants->firstOrFail();

        $this->mock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldReceive('charge')
                ->once()
                ->withArgs(fn (Order $order, string $method) => $method === 'qris' && (int) $order->total === 520000)
                ->andReturn([
                    'payment_reference' => 'KAEGGIE-1-1700000000',
                    'transaction_id' => 'trx-qris-123',
                    'qris_url' => 'https://api.sandbox.midtrans.com/v2/qris/qr-code.png',
                    'qr_string' => '000201010212',
                    'va_number' => null,
                    'biller_code' => null,
                    'bill_key' => null,
                    'expiry_time' => now()->addMinutes(15)->format('Y-m-d H:i:s'),
                ]);
        });

        $response = $this->actingAs($user)
            ->withSession(['cart_v2' => [$variant->id => 2]])
            ->post('/checkout', [
                'recipient_name' => 'Bunda Kaeggie',
                'destination_area_id' => 'DEST-JKT-1',
                'destination_area_name' => 'Jakarta Selatan',
                'shipping_service' => 'reg',
                'address' => 'Jl. Melati No. 10, Jakarta',
                'phone' => '081234567890',
                'payment_method' => 'qris',
            ]);

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertSame('qris', $order->payment_method);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame('KAEGGIE-1-1700000000', $order->payment_reference);
        $this->assertSame('https://api.sandbox.midtrans.com/v2/qris/qr-code.png', $order->qris_url);
        $this->assertEmpty(session('cart_v2', []));

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'product_name' => 'Magic Pillow',
            'variant_name' => 'M',
            'unit_price' => 250000,
            'quantity' => 2,
        ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'order_code' => $order->number,
            'midtrans_order_id' => 'KAEGGIE-1-1700000000',
            'payment_method' => 'qris',
            'gross_amount' => 520000,
            'status' => 'pending',
        ]);
        $this->assertCount(1, $order->payments);
        $this->assertSame('KAEGGIE-1-1700000000', $order->latestPayment?->midtrans_order_id);

        $response->assertRedirect(route('orders.show', ['order' => $order->id]));

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Menunggu Pembayaran')
            ->assertSee('https://api.sandbox.midtrans.com/v2/qris/qr-code.png');
    }

    public function test_checkout_with_bca_va_and_mandiri_bill_display_payment_details(): void
    {
        $user = User::factory()->create();
        $product = $this->createSampleProduct();
        $variant = $product->variants->firstOrFail();

        $this->mock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldReceive('charge')
                ->once()
                ->withArgs(fn (Order $order, string $method) => $method === 'bca_va')
                ->andReturn([
                    'payment_reference' => 'KAEGGIE-1-1700000001',
                    'va_number' => '12345678901234',
                    'qris_url' => null,
                    'qr_string' => null,
                    'biller_code' => null,
                    'bill_key' => null,
                    'expiry_time' => now()->addDay()->format('Y-m-d H:i:s'),
                ]);

            $mock->shouldReceive('charge')
                ->once()
                ->withArgs(fn (Order $order, string $method) => $method === 'mandiri_bill')
                ->andReturn([
                    'payment_reference' => 'KAEGGIE-2-1700000002',
                    'va_number' => '998877665544',
                    'biller_code' => '70012',
                    'bill_key' => '998877665544',
                    'qris_url' => null,
                    'qr_string' => null,
                    'expiry_time' => now()->addDay()->format('Y-m-d H:i:s'),
                ]);
        });

        $this->actingAs($user)
            ->withSession(['cart_v2' => [$variant->id => 1]])
            ->post('/checkout', [
                'recipient_name' => 'Ibu Sari',
                'destination_area_id' => 'DEST-BDG-1',
                'destination_area_name' => 'Bandung',
                'shipping_service' => 'reg',
                'address' => 'Bandung',
                'payment_method' => 'bca_va',
            ])
            ->assertRedirect();

        $bcaOrder = Order::where('payment_method', 'bca_va')->firstOrFail();
        $this->actingAs($user)
            ->get(route('orders.show', $bcaOrder))
            ->assertOk()
            ->assertSee('12345678901234');

        $this->actingAs($user)
            ->withSession(['cart_v2' => [$variant->id => 1]])
            ->post('/checkout', [
                'recipient_name' => 'Ibu Sari',
                'destination_area_id' => 'DEST-BDG-1',
                'destination_area_name' => 'Bandung',
                'shipping_service' => 'reg',
                'address' => 'Bandung',
                'payment_method' => 'mandiri_bill',
            ])
            ->assertRedirect();

        $mandiriOrder = Order::where('payment_method', 'mandiri_bill')->firstOrFail();
        $this->actingAs($user)
            ->get(route('orders.show', $mandiriOrder))
            ->assertOk()
            ->assertSee('70012')
            ->assertSee('998877665544');
    }

    public function test_checkout_marks_order_failed_restores_stock_and_hides_internal_error_when_midtrans_charge_fails(): void
    {
        $user = User::factory()->create();
        $product = $this->createSampleProduct(5);
        $variant = $product->variants->firstOrFail();
        $secretError = 'SECRET_INTERNAL_KEY_12345_SQL_DETAIL';

        $this->mock(MidtransService::class, function (MockInterface $mock) use ($secretError) {
            $mock->shouldReceive('charge')
                ->once()
                ->andThrow(new RuntimeException($secretError));
        });

        $response = $this->actingAs($user)
            ->from('/checkout')
            ->withSession(['cart_v2' => [$variant->id => 2]])
            ->post('/checkout', [
                'recipient_name' => 'Ibu Rina',
                'destination_area_id' => 'DEST-SBY-1',
                'destination_area_name' => 'Surabaya',
                'shipping_service' => 'reg',
                'address' => 'Surabaya',
                'payment_method' => 'bni_va',
            ]);

        $response->assertRedirect('/checkout');
        $response->assertSessionHasErrors();

        $errors = session('errors')->all();
        $joinedErrors = implode(' ', $errors);
        $this->assertStringContainsString('Pembayaran gagal diproses.', $joinedErrors);
        $this->assertStringNotContainsString($secretError, $joinedErrors);

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertSame('failed', $order->payment_status);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertSame(2, session('cart_v2.' . $variant->id));
    }

    public function test_midtrans_webhook_validates_signature_and_updates_payment_status_idempotently(): void
    {
        Config::set('services.midtrans.server_key', 'SB-Mid-server-test-key');

        $user = User::factory()->create();
        $order = Order::create([
            'user_id' => $user->id,
            'number' => 'ORDTEST001',
            'total' => 250000,
            'status' => 'pending',
            'payment_method' => 'qris',
            'payment_status' => 'pending',
            'payment_reference' => 'KAEGGIE-99-1700000000',
            'recipient_name' => 'Ibu Maya',
            'address' => 'Jakarta',
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'order_code' => $order->number,
            'midtrans_order_id' => $order->payment_reference,
            'payment_method' => 'qris',
            'gross_amount' => 250000,
            'status' => 'pending',
        ]);

        // Invalid signature -> 403
        $this->postJson('/api/payments/midtrans/webhook', [
            'order_id' => $order->payment_reference,
            'status_code' => '200',
            'gross_amount' => '250000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid-signature',
        ])->assertStatus(403);

        $validSignature = hash(
            'sha512',
            $order->payment_reference . '200' . '250000.00' . 'SB-Mid-server-test-key'
        );

        // Valid settlement -> paid
        $this->postJson('/api/payments/midtrans/webhook', [
            'order_id' => $order->payment_reference,
            'status_code' => '200',
            'gross_amount' => '250000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'trx-webhook-999',
            'payment_type' => 'qris',
            'signature_key' => $validSignature,
        ])->assertOk();

        $order->refresh();
        $payment->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('paid', $payment->status);
        $this->assertSame('trx-webhook-999', $payment->transaction_id);
        $this->assertSame('qris', $payment->payment_type);
        $this->assertNotNull($payment->paid_at);
        $this->assertIsArray($payment->raw_response);

        // Idempotent: subsequent expire/cancel notification when already paid -> 200 and stays paid
        $this->postJson('/api/payments/midtrans/webhook', [
            'order_id' => $order->payment_reference,
            'status_code' => '200',
            'gross_amount' => '250000.00',
            'transaction_status' => 'expire',
            'signature_key' => $validSignature,
        ])->assertOk()->assertJsonFragment(['message' => 'Already paid']);

        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_payment_status_polling_endpoint_authorizes_owner_and_admin_only(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $order = Order::create([
            'user_id' => $owner->id,
            'number' => 'ORDPOLL001',
            'total' => 250000,
            'status' => 'pending',
            'payment_method' => 'bri_va',
            'payment_status' => 'paid',
            'paid_at' => now(),
            'recipient_name' => 'Ibu Maya',
            'address' => 'Jakarta',
        ]);

        $this->actingAs($owner)
            ->getJson(route('orders.paymentStatus', $order))
            ->assertOk()
            ->assertJsonFragment(['payment_status' => 'paid']);

        $this->actingAs($admin)
            ->getJson(route('orders.paymentStatus', $order))
            ->assertOk()
            ->assertJsonFragment(['payment_status' => 'paid']);

        $this->actingAs($otherUser)
            ->getJson(route('orders.paymentStatus', $order))
            ->assertStatus(403);
    }

    public function test_payment_status_endpoint_actively_syncs_pending_order_with_midtrans(): void
    {
        $owner = User::factory()->create();
        $order = Order::create([
            'user_id' => $owner->id,
            'number' => 'ORDSYNC001',
            'total' => 250000,
            'status' => 'pending',
            'payment_method' => 'qris',
            'payment_status' => 'pending',
            'payment_reference' => 'KAEGGIE-88-1700000000',
            'recipient_name' => 'Ibu Maya',
            'address' => 'Jakarta',
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'order_code' => $order->number,
            'midtrans_order_id' => $order->payment_reference,
            'payment_method' => 'qris',
            'gross_amount' => 250000,
            'status' => 'pending',
        ]);

        $this->partialMock(MidtransService::class, function (MockInterface $mock) use ($order) {
            $mock->shouldReceive('checkTransactionStatus')
                ->once()
                ->with($order->payment_reference)
                ->andReturn([
                    'order_id' => $order->payment_reference,
                    'transaction_id' => 'trx-sync-88',
                    'payment_type' => 'qris',
                    'transaction_status' => 'settlement',
                    'fraud_status' => 'accept',
                ]);
        });

        $this->actingAs($owner)
            ->getJson(route('orders.paymentStatus', $order))
            ->assertOk()
            ->assertJsonFragment(['payment_status' => 'paid']);

        $order->refresh();
        $payment->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('paid', $payment->status);
        $this->assertSame('trx-sync-88', $payment->transaction_id);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_cart_and_checkout_reject_insufficient_stock(): void
    {
        $user = User::factory()->create();
        $product = $this->createSampleProduct(2);
        $variant = $product->variants->firstOrFail();

        $this->actingAs($user)
            ->from('/products')
            ->post('/cart/add', ['variant_id' => $variant->id, 'qty' => 5])
            ->assertRedirect('/products')
            ->assertSessionHasErrors();

        $this->assertNull(session('cart_v2.' . $variant->id));

        $response = $this->actingAs($user)
            ->from('/checkout')
            ->withSession(['cart_v2' => [$variant->id => 5]])
            ->post('/checkout', [
                'recipient_name' => 'Ibu Sari',
                'destination_area_id' => 'DEST-JKT-P',
                'destination_area_name' => 'Jakarta Pusat',
                'shipping_service' => 'reg',
                'address' => 'Jakarta',
                'payment_method' => 'qris',
            ]);

        $response->assertRedirect('/checkout');
        $response->assertSessionHasErrors();
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(2, $variant->fresh()->stock);
    }

    public function test_checkout_decrements_stock_and_expired_webhook_restores_stock_idempotently(): void
    {
        Config::set('services.midtrans.server_key', 'SB-Mid-server-test-key');

        $user = User::factory()->create();
        $product = $this->createSampleProduct(10);
        $variant = $product->variants->firstOrFail();

        $this->mock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldReceive('charge')
                ->once()
                ->andReturn([
                    'payment_reference' => 'KAEGGIE-STOCK-1',
                    'transaction_id' => 'trx-stock-1',
                    'payment_type' => 'qris',
                    'qris_url' => 'https://api.sandbox.midtrans.com/v2/qris/qr-code.png',
                    'qr_string' => null,
                    'va_number' => null,
                    'biller_code' => null,
                    'bill_key' => null,
                    'expiry_time' => now()->addMinutes(15)->format('Y-m-d H:i:s'),
                    'raw_response' => ['status_code' => '201'],
                ]);
        })->makePartial();

        $this->actingAs($user)
            ->withSession(['cart_v2' => [$variant->id => 3]])
            ->post('/checkout', [
                'recipient_name' => 'Ibu Sari',
                'destination_area_id' => 'DEST-JKT-S',
                'destination_area_name' => 'Jakarta Selatan',
                'shipping_service' => 'reg',
                'address' => 'Jakarta',
                'payment_method' => 'qris',
            ])
            ->assertRedirect();

        $this->assertSame(7, $variant->fresh()->stock);

        $order = Order::where('payment_reference', 'KAEGGIE-STOCK-1')->firstOrFail();
        $signature = hash(
            'sha512',
            $order->payment_reference . '202' . '780000.00' . 'SB-Mid-server-test-key'
        );

        // First expire webhook restores 3 units -> stock = 10
        $this->postJson('/api/payments/midtrans/webhook', [
            'order_id' => $order->payment_reference,
            'status_code' => '202',
            'gross_amount' => '780000.00',
            'transaction_status' => 'expire',
            'signature_key' => $signature,
        ])->assertOk();

        $this->assertSame('expired', $order->fresh()->payment_status);
        $this->assertSame(10, $variant->fresh()->stock);

        // Duplicate expire webhook must NOT restore stock twice
        $this->postJson('/api/payments/midtrans/webhook', [
            'order_id' => $order->payment_reference,
            'status_code' => '202',
            'gross_amount' => '780000.00',
            'transaction_status' => 'expire',
            'signature_key' => $signature,
        ])->assertOk();

        $this->assertSame(10, $variant->fresh()->stock);
    }

    public function test_payment_status_endpoint_is_rate_limited_to_30_requests_per_minute(): void
    {
        $owner = User::factory()->create();
        $order = Order::create([
            'user_id' => $owner->id,
            'number' => 'ORDRATE001',
            'total' => 250000,
            'status' => 'pending',
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'paid_at' => now(),
            'recipient_name' => 'Ibu Maya',
            'address' => 'Jakarta',
        ]);

        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($owner)
                ->getJson(route('orders.paymentStatus', $order))
                ->assertOk();
        }

        $this->actingAs($owner)
            ->getJson(route('orders.paymentStatus', $order))
            ->assertStatus(429);
    }

    public function test_midtrans_webhook_returns_404_for_unknown_order_and_handles_cancel_and_deny(): void
    {
        Config::set('services.midtrans.server_key', 'SB-Mid-server-test-key');

        $unknownRef = 'KAEGGIE-UNKNOWN-999';
        $unknownSig = hash('sha512', $unknownRef . '200' . '100000.00' . 'SB-Mid-server-test-key');

        $this->postJson('/api/payments/midtrans/webhook', [
            'order_id' => $unknownRef,
            'status_code' => '200',
            'gross_amount' => '100000.00',
            'transaction_status' => 'settlement',
            'signature_key' => $unknownSig,
        ])->assertStatus(404);

        $user = User::factory()->create();
        foreach (['cancel', 'deny'] as $index => $status) {
            $ref = 'KAEGGIE-FAIL-' . $index;
            $order = Order::create([
                'user_id' => $user->id,
                'number' => 'ORDFAIL00' . $index,
                'total' => 150000,
                'status' => 'pending',
                'payment_method' => 'qris',
                'payment_status' => 'pending',
                'payment_reference' => $ref,
                'recipient_name' => 'Ibu Test',
                'address' => 'Jakarta',
            ]);

            $sig = hash('sha512', $ref . '202' . '150000.00' . 'SB-Mid-server-test-key');
            $this->postJson('/api/payments/midtrans/webhook', [
                'order_id' => $ref,
                'status_code' => '202',
                'gross_amount' => '150000.00',
                'transaction_status' => $status,
                'signature_key' => $sig,
            ])->assertOk();

            $this->assertSame('failed', $order->fresh()->payment_status);
        }
    }

    public function test_owner_can_change_payment_method_for_pending_order(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $order = Order::create([
            'user_id' => $owner->id,
            'number' => 'ORDCHG001',
            'total' => 250000,
            'status' => 'pending',
            'payment_method' => 'qris',
            'payment_status' => 'pending',
            'payment_reference' => 'KAEGGIE-OLD-1',
            'qris_url' => 'https://api.sandbox.midtrans.com/v2/qris/old.png',
            'recipient_name' => 'Ibu Maya',
            'address' => 'Jakarta',
        ]);

        $oldPayment = Payment::create([
            'order_id' => $order->id,
            'order_code' => $order->number,
            'midtrans_order_id' => 'KAEGGIE-OLD-1',
            'payment_method' => 'qris',
            'gross_amount' => 250000,
            'status' => 'pending',
        ]);

        $this->mock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldReceive('charge')
                ->once()
                ->withArgs(fn (Order $o, string $method) => $method === 'bca_va')
                ->andReturn([
                    'payment_reference' => 'KAEGGIE-NEW-2',
                    'transaction_id' => 'trx-bca-2',
                    'payment_type' => 'bank_transfer',
                    'qris_url' => null,
                    'qr_string' => null,
                    'va_number' => '880011223344',
                    'biller_code' => null,
                    'bill_key' => null,
                    'expiry_time' => now()->addDay()->format('Y-m-d H:i:s'),
                    'raw_response' => ['status_code' => '201'],
                ]);
            $mock->shouldReceive('cancelTransaction')
                ->once()
                ->with('KAEGGIE-OLD-1');
        });

        // Other user forbidden
        $this->actingAs($otherUser)
            ->post(route('orders.changePaymentMethod', $order), ['payment_method' => 'bca_va'])
            ->assertStatus(403);

        // Owner switches to bca_va
        $this->actingAs($owner)
            ->post(route('orders.changePaymentMethod', $order), ['payment_method' => 'bca_va'])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('bca_va', $order->payment_method);
        $this->assertSame('KAEGGIE-NEW-2', $order->payment_reference);
        $this->assertSame('880011223344', $order->va_number);
        $this->assertNull($order->qris_url);

        $this->assertSame('cancelled', $oldPayment->fresh()->status);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'midtrans_order_id' => 'KAEGGIE-NEW-2',
            'payment_method' => 'bca_va',
            'status' => 'pending',
        ]);

        // Cannot change once paid
        $order->update(['payment_status' => 'paid']);
        $this->actingAs($owner)
            ->post(route('orders.changePaymentMethod', $order), ['payment_method' => 'bni_va'])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHasErrors();
    }

    public function test_change_payment_method_rejects_invalid_method_and_expired_order(): void
    {
        $owner = User::factory()->create();
        $order = Order::create([
            'user_id' => $owner->id,
            'number' => 'ORDEXP001',
            'total' => 250000,
            'status' => 'pending',
            'payment_method' => 'qris',
            'payment_status' => 'pending',
            'payment_reference' => 'KAEGGIE-EXP-1',
            'expires_at' => now()->addHour(),
            'recipient_name' => 'Ibu Maya',
            'address' => 'Jakarta',
        ]);

        // Invalid payment method
        $this->actingAs($owner)
            ->from(route('orders.show', $order))
            ->post(route('orders.changePaymentMethod', $order), ['payment_method' => 'invalid_channel'])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHasErrors('payment_method');

        // Expired order
        $order->update(['expires_at' => now()->subMinute()]);
        $this->actingAs($owner)
            ->post(route('orders.changePaymentMethod', $order), ['payment_method' => 'bca_va'])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHasErrors();

        $this->assertSame('qris', $order->fresh()->payment_method);
    }

    public function test_change_payment_method_keeps_old_order_and_payment_when_new_charge_fails(): void
    {
        $owner = User::factory()->create();
        $order = Order::create([
            'user_id' => $owner->id,
            'number' => 'ORDFAILCHG',
            'total' => 250000,
            'status' => 'pending',
            'payment_method' => 'qris',
            'payment_status' => 'pending',
            'payment_reference' => 'KAEGGIE-KEEP-1',
            'qris_url' => 'https://api.sandbox.midtrans.com/v2/qris/keep.png',
            'expires_at' => now()->addHour(),
            'recipient_name' => 'Ibu Maya',
            'address' => 'Jakarta',
        ]);

        $oldPayment = Payment::create([
            'order_id' => $order->id,
            'order_code' => $order->number,
            'midtrans_order_id' => 'KAEGGIE-KEEP-1',
            'payment_method' => 'qris',
            'gross_amount' => 250000,
            'status' => 'pending',
        ]);

        $this->mock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldReceive('charge')
                ->once()
                ->andThrow(new RuntimeException('Midtrans sandbox unavailable'));
        });

        $this->actingAs($owner)
            ->post(route('orders.changePaymentMethod', $order), ['payment_method' => 'bca_va'])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHasErrors();

        $order->refresh();
        $this->assertSame('qris', $order->payment_method);
        $this->assertSame('KAEGGIE-KEEP-1', $order->payment_reference);
        $this->assertSame('pending', $oldPayment->fresh()->status);
        $this->assertSame(1, $order->payments()->count());
    }

    public function test_consecutive_change_payment_method_requests_leave_only_one_pending_payment(): void
    {
        $owner = User::factory()->create();
        $order = Order::create([
            'user_id' => $owner->id,
            'number' => 'ORDSEQ001',
            'total' => 250000,
            'status' => 'pending',
            'payment_method' => 'qris',
            'payment_status' => 'pending',
            'payment_reference' => 'KAEGGIE-SEQ-1',
            'recipient_name' => 'Ibu Maya',
            'address' => 'Jakarta',
        ]);

        Payment::create([
            'order_id' => $order->id,
            'order_code' => $order->number,
            'midtrans_order_id' => 'KAEGGIE-SEQ-1',
            'payment_method' => 'qris',
            'gross_amount' => 250000,
            'status' => 'pending',
        ]);

        $this->mock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldReceive('charge')
                ->once()
                ->withArgs(fn (Order $o, string $m) => $m === 'bca_va')
                ->andReturn([
                    'payment_reference' => 'KAEGGIE-SEQ-2',
                    'transaction_id' => 'trx-seq-2',
                    'payment_type' => 'bank_transfer',
                    'qris_url' => null,
                    'qr_string' => null,
                    'va_number' => '111122223333',
                    'biller_code' => null,
                    'bill_key' => null,
                    'expiry_time' => now()->addDay()->format('Y-m-d H:i:s'),
                    'raw_response' => ['status_code' => '201'],
                ]);
            $mock->shouldReceive('cancelTransaction')->once()->with('KAEGGIE-SEQ-1');

            $mock->shouldReceive('charge')
                ->once()
                ->withArgs(fn (Order $o, string $m) => $m === 'bni_va')
                ->andReturn([
                    'payment_reference' => 'KAEGGIE-SEQ-3',
                    'transaction_id' => 'trx-seq-3',
                    'payment_type' => 'bank_transfer',
                    'qris_url' => null,
                    'qr_string' => null,
                    'va_number' => '444455556666',
                    'biller_code' => null,
                    'bill_key' => null,
                    'expiry_time' => now()->addDay()->format('Y-m-d H:i:s'),
                    'raw_response' => ['status_code' => '201'],
                ]);
            $mock->shouldReceive('cancelTransaction')->once()->with('KAEGGIE-SEQ-2');
        });

        $this->actingAs($owner)
            ->post(route('orders.changePaymentMethod', $order), ['payment_method' => 'bca_va'])
            ->assertRedirect(route('orders.show', $order));

        $this->actingAs($owner)
            ->post(route('orders.changePaymentMethod', $order), ['payment_method' => 'bni_va'])
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(1, $order->payments()->where('status', 'pending')->count());
        $this->assertSame(2, $order->payments()->where('status', 'cancelled')->count());
        $this->assertSame('KAEGGIE-SEQ-3', $order->fresh()->payment_reference);
    }

    public function test_webhook_on_cancelled_payment_reference_handles_settlement_and_cancel(): void
    {
        Config::set('services.midtrans.server_key', 'SB-Mid-server-test-key');

        $owner = User::factory()->create();
        $order = Order::create([
            'user_id' => $owner->id,
            'number' => 'ORDCAN001',
            'total' => 250000,
            'status' => 'pending',
            'payment_method' => 'bca_va',
            'payment_status' => 'pending',
            'payment_reference' => 'KAEGGIE-NEW-ACTIVE',
            'recipient_name' => 'Ibu Maya',
            'address' => 'Jakarta',
        ]);

        $cancelledOld = Payment::create([
            'order_id' => $order->id,
            'order_code' => $order->number,
            'midtrans_order_id' => 'KAEGGIE-OLD-CANCELLED-1',
            'payment_method' => 'qris',
            'gross_amount' => 250000,
            'status' => 'cancelled',
        ]);

        $cancelledOld2 = Payment::create([
            'order_id' => $order->id,
            'order_code' => $order->number,
            'midtrans_order_id' => 'KAEGGIE-OLD-CANCELLED-2',
            'payment_method' => 'bni_va',
            'gross_amount' => 250000,
            'status' => 'cancelled',
        ]);

        // Cancel webhook on already-cancelled reference returns 200 Ignored
        $cancelSig = hash('sha512', 'KAEGGIE-OLD-CANCELLED-2' . '202' . '250000.00' . 'SB-Mid-server-test-key');
        $this->postJson('/api/payments/midtrans/webhook', [
            'order_id' => 'KAEGGIE-OLD-CANCELLED-2',
            'status_code' => '202',
            'gross_amount' => '250000.00',
            'transaction_status' => 'cancel',
            'signature_key' => $cancelSig,
        ])->assertOk()->assertJsonFragment(['message' => 'Ignored']);
        $this->assertSame('cancelled', $cancelledOld2->fresh()->status);

        // Settlement webhook on cancelled reference marks payment paid, marks order paid, and logs critical
        Log::shouldReceive('critical')->once();
        $settleSig = hash('sha512', 'KAEGGIE-OLD-CANCELLED-1' . '200' . '250000.00' . 'SB-Mid-server-test-key');
        $this->postJson('/api/payments/midtrans/webhook', [
            'order_id' => 'KAEGGIE-OLD-CANCELLED-1',
            'status_code' => '200',
            'gross_amount' => '250000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'trx-late-1',
            'payment_type' => 'qris',
            'signature_key' => $settleSig,
        ])->assertOk();

        $this->assertSame('paid', $cancelledOld->fresh()->status);
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_webhook_settlement_on_cancelled_reference_cancels_active_pending_reference_and_syncs_order_fields(): void
    {
        Config::set('services.midtrans.server_key', 'SB-Mid-server-test-key');

        $owner = User::factory()->create();
        $order = Order::create([
            'user_id' => $owner->id,
            'number' => 'ORDCAN002',
            'total' => 250000,
            'status' => 'pending',
            'payment_method' => 'bca_va',
            'payment_status' => 'pending',
            'payment_reference' => 'KAEGGIE-ACTIVE-REF',
            'va_number' => '1234567890',
            'recipient_name' => 'Ibu Maya',
            'address' => 'Jakarta',
        ]);

        $cancelledOld = Payment::create([
            'order_id' => $order->id,
            'order_code' => $order->number,
            'midtrans_order_id' => 'KAEGGIE-OLD-CANCELLED',
            'payment_method' => 'qris',
            'gross_amount' => 250000,
            'status' => 'cancelled',
            'raw_response' => [
                'actions' => [
                    ['name' => 'generate-qr-code', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/old-qr.png'],
                ],
            ],
        ]);

        $activePending = Payment::create([
            'order_id' => $order->id,
            'order_code' => $order->number,
            'midtrans_order_id' => 'KAEGGIE-ACTIVE-REF',
            'payment_method' => 'bca_va',
            'gross_amount' => 250000,
            'status' => 'pending',
        ]);

        $this->mock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldReceive('verifySignature')->andReturn(true);
            $mock->shouldReceive('cancelTransaction')
                ->once()
                ->with('KAEGGIE-ACTIVE-REF');
        });

        Log::shouldReceive('critical')->once();

        $payload = [
            'order_id' => 'KAEGGIE-OLD-CANCELLED',
            'status_code' => '200',
            'gross_amount' => '250000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'trx-late-settle-1',
            'payment_type' => 'qris',
            'signature_key' => 'mocked',
        ];

        $this->postJson('/api/payments/midtrans/webhook', $payload)->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('qris', $order->payment_method);
        $this->assertSame('KAEGGIE-OLD-CANCELLED', $order->payment_reference);
        $this->assertSame('https://api.sandbox.midtrans.com/v2/qris/old-qr.png', $order->qris_url);
        $this->assertNull($order->va_number);

        $this->assertSame('paid', $cancelledOld->fresh()->status);
        $this->assertSame('cancelled', $activePending->fresh()->status);

        // Sending the exact same webhook a second time is idempotent
        $this->postJson('/api/payments/midtrans/webhook', $payload)
            ->assertOk()
            ->assertJsonFragment(['message' => 'Already paid']);
    }

    public function test_webhook_pending_on_cancelled_reference_is_ignored_without_reviving_payment(): void
    {
        Config::set('services.midtrans.server_key', 'SB-Mid-server-test-key');

        $owner = User::factory()->create();
        $order = Order::create([
            'user_id' => $owner->id,
            'number' => 'ORDCAN003',
            'total' => 250000,
            'status' => 'pending',
            'payment_method' => 'bca_va',
            'payment_status' => 'pending',
            'payment_reference' => 'KAEGGIE-ACTIVE-3',
            'recipient_name' => 'Ibu Maya',
            'address' => 'Jakarta',
        ]);

        $cancelledPayment = Payment::create([
            'order_id' => $order->id,
            'order_code' => $order->number,
            'midtrans_order_id' => 'KAEGGIE-CANCELLED-3',
            'payment_method' => 'qris',
            'gross_amount' => 250000,
            'status' => 'cancelled',
        ]);

        $sig = hash('sha512', 'KAEGGIE-CANCELLED-3' . '201' . '250000.00' . 'SB-Mid-server-test-key');
        $this->postJson('/api/payments/midtrans/webhook', [
            'order_id' => 'KAEGGIE-CANCELLED-3',
            'status_code' => '201',
            'gross_amount' => '250000.00',
            'transaction_status' => 'pending',
            'signature_key' => $sig,
        ])->assertOk()->assertJsonFragment(['message' => 'Ignored']);

        $this->assertSame('cancelled', $cancelledPayment->fresh()->status);
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_webhook_settlement_on_cancelled_reference_does_not_change_expired_order_status(): void
    {
        Config::set('services.midtrans.server_key', 'SB-Mid-server-test-key');

        $owner = User::factory()->create();
        $order = Order::create([
            'user_id' => $owner->id,
            'number' => 'ORDCAN004',
            'total' => 250000,
            'status' => 'pending',
            'payment_method' => 'qris',
            'payment_status' => 'expired',
            'payment_reference' => 'KAEGGIE-EXP-ACTIVE',
            'recipient_name' => 'Ibu Maya',
            'address' => 'Jakarta',
        ]);

        $cancelledPayment = Payment::create([
            'order_id' => $order->id,
            'order_code' => $order->number,
            'midtrans_order_id' => 'KAEGGIE-EXP-CANCELLED',
            'payment_method' => 'qris',
            'gross_amount' => 250000,
            'status' => 'cancelled',
        ]);

        Log::shouldReceive('critical')->once();

        $sig = hash('sha512', 'KAEGGIE-EXP-CANCELLED' . '200' . '250000.00' . 'SB-Mid-server-test-key');
        $this->postJson('/api/payments/midtrans/webhook', [
            'order_id' => 'KAEGGIE-EXP-CANCELLED',
            'status_code' => '200',
            'gross_amount' => '250000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'trx-late-exp-1',
            'payment_type' => 'qris',
            'signature_key' => $sig,
        ])->assertOk();

        $this->assertSame('paid', $cancelledPayment->fresh()->status);
        $this->assertSame('expired', $order->fresh()->payment_status);
    }

    public function test_change_payment_method_cancels_new_reference_and_keeps_old_order_when_db_transaction_fails(): void
    {
        $owner = User::factory()->create();
        $order = Order::create([
            'user_id' => $owner->id,
            'number' => 'ORDDBFAIL1',
            'total' => 250000,
            'status' => 'pending',
            'payment_method' => 'qris',
            'payment_status' => 'pending',
            'payment_reference' => 'KAEGGIE-OLD-SAFE',
            'qris_url' => 'https://api.sandbox.midtrans.com/v2/qris/old-safe.png',
            'expires_at' => now()->addHour(),
            'recipient_name' => 'Ibu Maya',
            'address' => 'Jakarta',
        ]);

        $oldPayment = Payment::create([
            'order_id' => $order->id,
            'order_code' => $order->number,
            'midtrans_order_id' => 'KAEGGIE-OLD-SAFE',
            'payment_method' => 'qris',
            'gross_amount' => 250000,
            'status' => 'pending',
        ]);

        $this->mock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldReceive('charge')
                ->once()
                ->withArgs(fn (Order $o, string $m) => $m === 'bca_va')
                ->andReturn([
                    'payment_reference' => 'KAEGGIE-NEW-ORPHAN',
                    'transaction_id' => 'trx-orphan',
                    'payment_type' => 'bank_transfer',
                    'qris_url' => null,
                    'qr_string' => null,
                    'va_number' => '999988887777',
                    'biller_code' => null,
                    'bill_key' => null,
                    'expiry_time' => now()->addDay()->format('Y-m-d H:i:s'),
                    'raw_response' => ['status_code' => '201'],
                ]);

            $mock->shouldReceive('cancelTransaction')
                ->once()
                ->with('KAEGGIE-NEW-ORPHAN');
        });

        Payment::creating(function () {
            throw new RuntimeException('SENSITIVE_DB_CONNECTION_DETAIL');
        });

        Log::shouldReceive('critical')->once();

        try {
            $response = $this->actingAs($owner)
                ->post(route('orders.changePaymentMethod', $order), ['payment_method' => 'bca_va']);

            $response->assertRedirect(route('orders.show', $order));
            $response->assertSessionHasErrors();

            $joinedErrors = implode(' ', session('errors')->all());
            $this->assertStringNotContainsString('SENSITIVE_DB_CONNECTION_DETAIL', $joinedErrors);

            $order->refresh();
            $this->assertSame('qris', $order->payment_method);
            $this->assertSame('KAEGGIE-OLD-SAFE', $order->payment_reference);
            $this->assertSame('pending', $oldPayment->fresh()->status);
            $this->assertSame(1, $order->payments()->count());
        } finally {
            Payment::flushEventListeners();
        }
    }

    public function test_checkout_with_reverse_ordered_cart_items_succeeds(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Sleep Gear', 'slug' => 'sleep-gear-rev']);
        $productA = Product::create([
            'name' => 'Product A',
            'slug' => 'product-a',
            'description' => 'Desc A',
            'price' => 100000,
            'stock' => 5,
            'category_id' => $category->id,
        ]);
        $variantA = ProductVariant::factory()->create([
            'product_id' => $productA->id,
            'name' => 'S',
            'price' => 100000,
            'stock' => 5,
        ]);
        $productB = Product::create([
            'name' => 'Product B',
            'slug' => 'product-b',
            'description' => 'Desc B',
            'price' => 200000,
            'stock' => 5,
            'category_id' => $category->id,
        ]);
        $variantB = ProductVariant::factory()->create([
            'product_id' => $productB->id,
            'name' => 'L',
            'price' => 200000,
            'stock' => 5,
        ]);

        $this->mock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldReceive('charge')
                ->once()
                ->andReturn([
                    'payment_reference' => 'KAEGGIE-REV-1',
                    'transaction_id' => 'trx-rev-1',
                    'payment_type' => 'qris',
                    'qris_url' => 'https://api.sandbox.midtrans.com/v2/qris/rev.png',
                    'qr_string' => null,
                    'va_number' => null,
                    'biller_code' => null,
                    'bill_key' => null,
                    'expiry_time' => now()->addMinutes(15)->format('Y-m-d H:i:s'),
                ]);
        });

        $response = $this->actingAs($user)
            ->withSession([
                'cart_v2' => [
                    $variantB->id => 1,
                    $variantA->id => 2,
                ],
            ])
            ->post('/checkout', [
                'recipient_name' => 'Ibu Rina',
                'destination_area_id' => 'DEST-JKT-B',
                'destination_area_name' => 'Jakarta Barat',
                'shipping_service' => 'reg',
                'address' => 'Jakarta',
                'payment_method' => 'qris',
            ]);

        $order = Order::where('payment_reference', 'KAEGGIE-REV-1')->firstOrFail();
        $response->assertRedirect(route('orders.show', ['order' => $order->id]));
        $this->assertSame(400000, (int) $order->subtotal);
        $this->assertSame(20000, (int) $order->shipping_cost);
        $this->assertSame(420000, (int) $order->total);
        $this->assertSame(3, $variantA->fresh()->stock);
        $this->assertSame(4, $variantB->fresh()->stock);
    }

    public function test_cart_add_json_returns_expected_payload_and_updates_quantities(): void
    {
        $user = User::factory()->create();
        $product = $this->createSampleProduct(stock: 5);
        $variant = $product->variants->firstOrFail();

        $firstResponse = $this->actingAs($user)
            ->postJson('/cart/add', ['variant_id' => $variant->id, 'qty' => 2]);

        $firstResponse->assertOk()
            ->assertJson([
                'message' => 'Ditambahkan ke keranjang',
                'cart_count' => 2,
                'cart_url' => route('cart.index'),
                'item' => [
                    'product_name' => 'Magic Pillow',
                    'variant_name' => 'M',
                    'qty_added' => 2,
                    'qty_in_cart' => 2,
                    'remaining_addable' => 3,
                    'image_url' => $variant->image_url,
                ],
            ]);

        $secondResponse = $this->actingAs($user)
            ->postJson('/cart/add', ['variant_id' => $variant->id, 'qty' => 2]);

        $secondResponse->assertOk()
            ->assertJson([
                'message' => 'Ditambahkan ke keranjang',
                'cart_count' => 4,
                'cart_url' => route('cart.index'),
                'item' => [
                    'product_name' => 'Magic Pillow',
                    'variant_name' => 'M',
                    'qty_added' => 2,
                    'qty_in_cart' => 4,
                    'remaining_addable' => 1,
                    'image_url' => $variant->image_url,
                ],
            ]);
    }

    public function test_cart_add_json_rejects_insufficient_stock_exceeding_99_and_inactive_variant(): void
    {
        $user = User::factory()->create();
        $product = $this->createSampleProduct(stock: 3);
        $variant = $product->variants->firstOrFail();

        $this->actingAs($user)
            ->withSession(['cart_v2' => [$variant->id => 2]])
            ->postJson('/cart/add', ['variant_id' => $variant->id, 'qty' => 2])
            ->assertStatus(422)
            ->assertJson(['message' => 'Jumlah melebihi stok tersedia (3).']);

        $this->assertSame(2, session('cart_v2.' . $variant->id));

        $largeVariant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'XL',
            'price' => 300000,
            'stock' => 150,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->withSession(['cart_v2' => [$largeVariant->id => 98]])
            ->postJson('/cart/add', ['variant_id' => $largeVariant->id, 'qty' => 2])
            ->assertStatus(422)
            ->assertJson(['message' => 'Jumlah maksimal per varian di keranjang adalah 99.']);

        $this->assertSame(98, session('cart_v2.' . $largeVariant->id));

        $inactiveVariant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'XXL',
            'price' => 350000,
            'stock' => 5,
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->postJson('/cart/add', ['variant_id' => $inactiveVariant->id, 'qty' => 1])
            ->assertStatus(422)
            ->assertJson(['message' => 'Varian produk yang dipilih tidak tersedia.']);
    }

    public function test_cart_add_json_returns_401_for_guest_and_non_json_flashes_cart_added(): void
    {
        $product = $this->createSampleProduct(stock: 5);
        $variant = $product->variants->firstOrFail();

        $this->postJson('/cart/add', ['variant_id' => $variant->id, 'qty' => 1])
            ->assertStatus(401);

        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('products.show', $product->slug))
            ->post('/cart/add', ['variant_id' => $variant->id, 'qty' => 2]);

        $response->assertRedirect(route('products.show', $product->slug));
        $response->assertSessionHas('cart_added', [
            'product_name' => 'Magic Pillow',
            'variant_name' => 'M',
            'qty_added' => 2,
            'qty_in_cart' => 2,
            'image_url' => $variant->image_url,
            'cart_count' => 2,
        ]);
    }

    public function test_layout_renders_toast_region_and_non_json_cart_added_flash(): void
    {
        $user = User::factory()->create();
        $product = $this->createSampleProduct(stock: 5);
        $variant = $product->variants->firstOrFail();

        $this->actingAs($user)
            ->followingRedirects()
            ->from(route('products.show', $product->slug))
            ->post('/cart/add', ['variant_id' => $variant->id, 'qty' => 2])
            ->assertOk()
            ->assertSee('id="kaeggie-toast-region"', false)
            ->assertSee('data-cart-count', false)
            ->assertSee('data-cart-added-flash=', false)
            ->assertSee('Magic Pillow', false);
    }
}
