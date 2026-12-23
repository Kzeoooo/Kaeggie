<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManualShippingTest extends TestCase
{
    use RefreshDatabase;

    private function createPaidOrder(User $customer, int $shippingCost = 20000): Order
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'name' => 'Hugging Pillow']);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => 190000,
            'stock' => 10,
            'pack_weight_g' => 650,
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'number' => 'ORD-SHIP-' . rand(100, 999),
            'subtotal' => 190000,
            'shipping_cost' => $shippingCost,
            'total' => 190000 + $shippingCost,
            'status' => 'processing',
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'recipient_name' => 'Ibu Rina',
            'phone' => '08123456789',
            'address' => 'Jl. Melati No. 5',
            'destination_area_id' => 'AREA-1',
            'destination_area_name' => 'Pesanggrahan, Jakarta Selatan',
            'destination_postal_code' => '12250',
            'shipping_courier' => 'JNE',
            'shipping_service' => 'REG',
            'shipping_service_name' => 'Reguler',
            'shipping_weight_g' => 650,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'product_name' => 'Hugging Pillow',
            'variant_name' => 'M',
            'unit_price' => 190000,
            'quantity' => 1,
            'price' => 190000,
        ]);

        return $order;
    }

    public function test_only_admin_can_access_label_mark_shipped_and_shipping_report(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $otherCustomer = User::factory()->create(['role' => 'user']);
        $order = $this->createPaidOrder($customer);

        $this->actingAs($customer)->get(route('admin.orders.label', $order))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.orders.ship', $order), [])->assertForbidden();
        $this->actingAs($customer)->get(route('admin.orders.shippingReport'))->assertForbidden();

        // Customer cannot view another customer's order
        $this->actingAs($otherCustomer)->get(route('orders.show', $order))->assertForbidden();
    }

    public function test_admin_can_filter_needs_shipping_print_label_mark_shipped_and_view_report(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => 'user']);
        $order = $this->createPaidOrder($customer, 20000);

        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['needs_shipping' => 1]))
            ->assertOk()
            ->assertSee('#' . $order->id);

        $this->actingAs($admin)
            ->get(route('admin.orders.label', $order))
            ->assertOk()
            ->assertSee('Ibu Rina')
            ->assertSee('08123456789')
            ->assertSee('Hugging Pillow')
            ->assertSee('650 g');

        // Validation requires tracking_number
        $this->actingAs($admin)
            ->post(route('admin.orders.ship', $order), [
                'tracking_number' => '',
                'shipped_at' => now()->format('Y-m-d'),
            ])
            ->assertSessionHasErrors('tracking_number');

        // Mark shipped with actual cost 25000 (diff = -5000)
        $this->actingAs($admin)
            ->post(route('admin.orders.ship', $order), [
                'tracking_number' => 'JNE-RESI-001',
                'shipped_at' => now()->format('Y-m-d'),
                'shipping_actual_cost' => 25000,
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame('shipped', $order->status);
        $this->assertSame('JNE-RESI-001', $order->tracking_number);
        $this->assertSame(25000, $order->shipping_actual_cost);

        // Customer sees tracking number on their order page
        $this->actingAs($customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('JNE-RESI-001');

        // Admin shipping variance report shows totals
        $this->actingAs($admin)
            ->get(route('admin.orders.shippingReport'))
            ->assertOk()
            ->assertSee('Rp 20.000')
            ->assertSee('Rp 25.000')
            ->assertSee('-Rp 5.000');
    }
}
