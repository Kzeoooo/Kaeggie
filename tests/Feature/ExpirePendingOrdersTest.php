<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class ExpirePendingOrdersTest extends TestCase
{
    use RefreshDatabase;

    private function createOrderWithStock(int $stock, int $qty, bool $expired = true, string $reference = 'KAEGGIE-EXP-CMD-1'): array
    {
        $user = User::factory()->create();
        $category = Category::create([
            'name' => 'Sleep Gear ' . $reference,
            'slug' => 'sleep-gear-' . strtolower($reference),
        ]);
        $product = Product::create([
            'name' => 'Magic Pillow ' . $reference,
            'slug' => 'magic-pillow-' . strtolower($reference),
            'description' => 'Bantal tidur bayi',
            'price' => 250000,
            'stock' => $stock,
            'category_id' => $category->id,
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => 250000,
            'stock' => $stock,
        ]);

        $order = Order::create([
            'user_id' => $user->id,
            'number' => 'ORD-' . $reference,
            'total' => 250000 * $qty,
            'status' => 'pending',
            'payment_method' => 'qris',
            'payment_status' => 'pending',
            'payment_reference' => $reference,
            'expires_at' => $expired ? now()->subMinutes(10) : now()->addMinutes(10),
            'recipient_name' => 'Ibu Maya',
            'address' => 'Jakarta',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'unit_price' => 250000,
            'quantity' => $qty,
            'price' => 250000,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'order_code' => $order->number,
            'midtrans_order_id' => $reference,
            'payment_method' => 'qris',
            'gross_amount' => 250000 * $qty,
            'status' => 'pending',
        ]);

        return [$order, $variant];
    }

    public function test_expired_order_becomes_expired_and_restores_stock(): void
    {
        [$order, $product] = $this->createOrderWithStock(stock: 5, qty: 2, expired: true, reference: 'KAEGGIE-EXP-1');

        $this->partialMock(MidtransService::class, function (MockInterface $mock) use ($order) {
            $mock->shouldReceive('checkTransactionStatus')
                ->once()
                ->with($order->payment_reference)
                ->andReturn([
                    'order_id' => $order->payment_reference,
                    'transaction_status' => 'expire',
                    'status_code' => '202',
                ]);
        });

        $this->artisan('orders:expire-pending')->assertSuccessful();

        $this->assertSame('expired', $order->fresh()->payment_status);
        $this->assertSame(7, $product->fresh()->stock);
    }

    public function test_expired_order_already_settled_in_midtrans_becomes_paid_without_restoring_stock(): void
    {
        [$order, $product] = $this->createOrderWithStock(stock: 5, qty: 2, expired: true, reference: 'KAEGGIE-SET-1');

        $this->partialMock(MidtransService::class, function (MockInterface $mock) use ($order) {
            $mock->shouldReceive('checkTransactionStatus')
                ->once()
                ->with($order->payment_reference)
                ->andReturn([
                    'order_id' => $order->payment_reference,
                    'transaction_id' => 'trx-settled-cmd-1',
                    'payment_type' => 'qris',
                    'transaction_status' => 'settlement',
                    'fraud_status' => 'accept',
                ]);
        });

        $this->artisan('orders:expire-pending')->assertSuccessful();

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_network_error_leaves_order_and_stock_unchanged_and_logs_warning(): void
    {
        [$order, $product] = $this->createOrderWithStock(stock: 5, qty: 2, expired: true, reference: 'KAEGGIE-NET-1');

        $this->partialMock(MidtransService::class, function (MockInterface $mock) use ($order) {
            $mock->shouldReceive('checkTransactionStatus')
                ->once()
                ->with($order->payment_reference)
                ->andThrow(new RuntimeException('Connection timed out'));
        });

        Log::shouldReceive('warning')->once();

        $this->artisan('orders:expire-pending')->assertSuccessful();

        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_running_command_twice_does_not_restore_stock_twice(): void
    {
        [$order, $product] = $this->createOrderWithStock(stock: 5, qty: 3, expired: true, reference: 'KAEGGIE-IDEMP-1');

        $this->partialMock(MidtransService::class, function (MockInterface $mock) use ($order) {
            $mock->shouldReceive('checkTransactionStatus')
                ->once()
                ->with($order->payment_reference)
                ->andReturn([
                    'order_id' => $order->payment_reference,
                    'status_code' => '404',
                ]);
        });

        $this->artisan('orders:expire-pending')->assertSuccessful();
        $this->artisan('orders:expire-pending')->assertSuccessful();

        $this->assertSame('expired', $order->fresh()->payment_status);
        $this->assertSame(8, $product->fresh()->stock);
    }

    public function test_unexpired_pending_order_is_not_touched(): void
    {
        [$order, $product] = $this->createOrderWithStock(stock: 5, qty: 2, expired: false, reference: 'KAEGGIE-FUTURE-1');

        $this->partialMock(MidtransService::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('checkTransactionStatus');
        });

        $this->artisan('orders:expire-pending')->assertSuccessful();

        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertSame(5, $product->fresh()->stock);
    }
}
