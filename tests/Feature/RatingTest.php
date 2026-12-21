<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RatingTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(): Product
    {
        $category = Category::create(['name' => 'Sleep Gear', 'slug' => 'sleep-gear']);

        return Product::create([
            'name' => 'Magic Pillow',
            'slug' => 'magic-pillow',
            'description' => 'Bantal tidur bayi',
            'price' => 250000,
            'stock' => 10,
            'category_id' => $category->id,
        ]);
    }

    private function createOrderForProduct(User $user, Product $product, string $status): Order
    {
        $order = Order::create([
            'user_id' => $user->id,
            'number' => 'ORDRAT-' . strtoupper($status) . '-' . random_int(100, 999),
            'total' => 250000,
            'status' => $status,
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'recipient_name' => 'Ibu Maya',
            'address' => 'Jakarta',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 250000,
        ]);

        return $order;
    }

    public function test_guest_cannot_submit_rating(): void
    {
        $product = $this->createProduct();

        $this->post(route('products.ratings.store', $product->slug), [
            'rating' => 5,
            'comment' => 'Sangat nyaman',
        ])->assertRedirect('/login');
    }

    public function test_user_cannot_submit_rating_before_order_is_delivered(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();
        $pendingOrder = $this->createOrderForProduct($user, $product, 'shipped');

        $this->actingAs($user)
            ->from(route('orders.show', $pendingOrder))
            ->post(route('products.ratings.store', $product->slug), [
                'order_id' => $pendingOrder->id,
                'rating' => 5,
                'comment' => 'Belum sampai sudah coba review',
            ])
            ->assertRedirect(route('orders.show', $pendingOrder))
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('ratings', 0);

        $this->actingAs($user)
            ->get(route('orders.show', $pendingOrder))
            ->assertOk()
            ->assertSee('setelah pesanan berstatus');
    }

    public function test_user_can_submit_rating_from_my_orders_when_delivered_and_cannot_duplicate(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();
        $deliveredOrder = $this->createOrderForProduct($user, $product, 'delivered');

        // My Orders index shows "Beri Rating" CTA
        $this->actingAs($user)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Beri Rating');

        // Order detail shows review form
        $this->actingAs($user)
            ->get(route('orders.show', $deliveredOrder))
            ->assertOk()
            ->assertSee('Kirim Rating');

        // Submit rating from My Orders
        $this->actingAs($user)
            ->from(route('orders.show', $deliveredOrder))
            ->post(route('products.ratings.store', $product->slug), [
                'order_id' => $deliveredOrder->id,
                'rating' => 5,
                'comment' => 'Lembut sekali untuk si kecil!',
            ])
            ->assertRedirect(route('orders.show', $deliveredOrder))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('ratings', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'order_id' => $deliveredOrder->id,
            'rating' => 5,
        ]);

        // Duplicate rating by same user for same product is rejected
        $this->actingAs($user)
            ->from(route('orders.show', $deliveredOrder))
            ->post(route('products.ratings.store', $product->slug), [
                'order_id' => $deliveredOrder->id,
                'rating' => 4,
                'comment' => 'Ulasan kedua',
            ])
            ->assertRedirect(route('orders.show', $deliveredOrder))
            ->assertSessionHasErrors();

        $this->assertSame(1, Rating::where('product_id', $product->id)->count());

        // My Orders & Product page reflect the submitted review
        $this->actingAs($user)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Sudah Diulas');

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('Lembut sekali untuk si kecil!');
    }

    public function test_rating_must_be_between_1_and_5(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();
        $deliveredOrder = $this->createOrderForProduct($user, $product, 'delivered');

        $this->actingAs($user)
            ->post(route('products.ratings.store', $product->slug), [
                'order_id' => $deliveredOrder->id,
                'rating' => 6,
            ])
            ->assertSessionHasErrors('rating');
    }

    public function test_concurrent_duplicate_rating_returns_error_message_instead_of_500(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();
        $deliveredOrder = $this->createOrderForProduct($user, $product, 'delivered');

        Rating::creating(function () use ($user, $product, $deliveredOrder) {
            DB::table('ratings')->insert([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'order_id' => $deliveredOrder->id,
                'rating' => 5,
                'comment' => 'Concurrent insert',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        try {
            $response = $this->actingAs($user)
                ->from(route('orders.show', $deliveredOrder))
                ->post(route('products.ratings.store', $product->slug), [
                    'order_id' => $deliveredOrder->id,
                    'rating' => 4,
                    'comment' => 'Second request',
                ]);

            $response->assertRedirect(route('orders.show', $deliveredOrder));
            $response->assertSessionHasErrors();
            $this->assertStringContainsString(
                'Anda sudah memberikan rating untuk produk ini.',
                implode(' ', session('errors')->all())
            );
        } finally {
            Rating::flushEventListeners();
        }
    }
}
