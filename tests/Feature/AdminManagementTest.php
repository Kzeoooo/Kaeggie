<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_routes(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get('/admin/products')->assertStatus(403);
        $this->actingAs($user)->get('/admin/categories')->assertStatus(403);
        $this->actingAs($user)->get('/admin/orders')->assertStatus(403);
        $this->actingAs($user)->get('/admin/users')->assertStatus(403);
    }

    public function test_admin_can_manage_categories_and_products(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Create category
        $this->actingAs($admin)
            ->post('/admin/categories', ['name' => 'Travel Gear'])
            ->assertRedirect('/admin/categories');

        $category = Category::where('name', 'Travel Gear')->firstOrFail();

        // Create product
        $this->actingAs($admin)
            ->post('/admin/products', [
                'name' => 'Kaeggie Travel Pillow',
                'description' => 'Bantal travel nyaman untuk anak',
                'price' => 199000,
                'category_id' => $category->id,
            ])
            ->assertRedirect('/admin/products');

        $product = Product::where('name', 'Kaeggie Travel Pillow')->firstOrFail();

        // Update product
        $this->actingAs($admin)
            ->put('/admin/products/' . $product->id, [
                'name' => 'Kaeggie Travel Pillow Pro',
                'description' => 'Bantal travel ergonomis',
                'price' => 219000,
                'category_id' => $category->id,
            ])
            ->assertRedirect('/admin/products');

        $this->assertSame('Kaeggie Travel Pillow Pro', $product->fresh()->name);

        // Delete product & category
        $this->actingAs($admin)
            ->delete('/admin/products/' . $product->id)
            ->assertRedirect('/admin/products');

        $this->actingAs($admin)
            ->delete('/admin/categories/' . $category->id)
            ->assertRedirect('/admin/categories');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_admin_can_view_users_and_update_order_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);

        $order = Order::create([
            'user_id' => $customer->id,
            'number' => 'ORDADM001',
            'total' => 250000,
            'status' => 'pending',
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'recipient_name' => 'Ibu Dina',
            'address' => 'Semarang',
        ]);

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee($customer->email);

        $this->actingAs($admin)
            ->from('/admin/orders/' . $order->id)
            ->patch('/admin/orders/' . $order->id . '/status', [
                'status' => 'processing',
            ])
            ->assertRedirect('/admin/orders/' . $order->id);

        $this->assertSame('processing', $order->fresh()->status);
    }
}
