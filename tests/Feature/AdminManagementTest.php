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
        $category = Category::create(['name' => 'Sleep Gear', 'slug' => 'sleep-gear']);
        $product = Product::create([
            'name' => 'Magic Pillow',
            'slug' => 'magic-pillow',
            'price' => 250000,
            'stock' => 10,
            'category_id' => $category->id,
        ]);
        $customer = User::factory()->create();
        $order = Order::create([
            'user_id' => $customer->id,
            'number' => 'ORD403TEST',
            'total' => 250000,
            'status' => 'pending',
            'recipient_name' => 'Ibu Test',
            'address' => 'Jakarta',
        ]);

        // Guest redirected to login on all admin routes
        $this->get('/admin/products')->assertRedirect('/login');
        $this->get('/admin/categories')->assertRedirect('/login');
        $this->get('/admin/orders')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');

        // Regular user gets 403 on every admin route
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/products')->assertStatus(403);
        $this->actingAs($user)->get('/admin/products/create')->assertStatus(403);
        $this->actingAs($user)->post('/admin/products', [])->assertStatus(403);
        $this->actingAs($user)->get('/admin/products/' . $product->id . '/edit')->assertStatus(403);
        $this->actingAs($user)->put('/admin/products/' . $product->id, [])->assertStatus(403);
        $this->actingAs($user)->delete('/admin/products/' . $product->id)->assertStatus(403);

        $this->actingAs($user)->get('/admin/categories')->assertStatus(403);
        $this->actingAs($user)->get('/admin/categories/create')->assertStatus(403);
        $this->actingAs($user)->post('/admin/categories', [])->assertStatus(403);
        $this->actingAs($user)->get('/admin/categories/' . $category->id . '/edit')->assertStatus(403);
        $this->actingAs($user)->put('/admin/categories/' . $category->id, [])->assertStatus(403);
        $this->actingAs($user)->delete('/admin/categories/' . $category->id)->assertStatus(403);

        $this->actingAs($user)->get('/admin/users')->assertStatus(403);
        $this->actingAs($user)->get('/admin/orders')->assertStatus(403);
        $this->actingAs($user)->get('/admin/orders/' . $order->id)->assertStatus(403);
        $this->actingAs($user)->patch('/admin/orders/' . $order->id . '/status', ['status' => 'processing'])->assertStatus(403);
    }

    public function test_admin_can_manage_categories_and_products(): void
    {
        $admin = User::factory()->admin()->create();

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
                'category_id' => $category->id,
                'variants' => [
                    [
                        'name' => 'M',
                        'price' => 199000,
                        'stock' => 15,
                        'pack_weight_g' => 450,
                        'pack_length_cm' => 28,
                        'pack_width_cm' => 20,
                        'pack_height_cm' => 8,
                        'is_active' => true,
                    ],
                ],
            ])
            ->assertRedirect('/admin/products');

        $product = Product::where('name', 'Kaeggie Travel Pillow')->firstOrFail();

        // Update product
        $this->actingAs($admin)
            ->put('/admin/products/' . $product->id, [
                'name' => 'Kaeggie Travel Pillow Pro',
                'description' => 'Bantal travel ergonomis',
                'category_id' => $category->id,
                'variants' => [
                    [
                        'id' => $product->variants()->firstOrFail()->id,
                        'name' => 'M',
                        'price' => 219000,
                        'stock' => 20,
                        'pack_weight_g' => 450,
                        'pack_length_cm' => 28,
                        'pack_width_cm' => 20,
                        'pack_height_cm' => 8,
                        'is_active' => true,
                    ],
                ],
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
        $admin = User::factory()->admin()->create();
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

        $unpaidOrder = Order::create([
            'user_id' => $customer->id,
            'number' => 'ORDADM002',
            'total' => 190000,
            'status' => 'pending',
            'payment_method' => 'bca_va',
            'payment_status' => 'pending',
            'recipient_name' => 'Ibu Sari',
            'address' => 'Bandung',
        ]);

        $this->actingAs($admin)
            ->get('/admin/orders')
            ->assertOk()
            ->assertSee('Sudah Dibayar')
            ->assertSee('Belum Dibayar')
            ->assertSee('Rp 250.000');

        $this->actingAs($admin)
            ->get('/admin/orders?payment_status=paid')
            ->assertOk()
            ->assertSee('#' . $order->id)
            ->assertDontSee('#' . $unpaidOrder->id);

        $this->actingAs($admin)
            ->get('/admin/orders/' . $order->id)
            ->assertOk()
            ->assertSee('Sudah Dibayar (Paid)')
            ->assertSee('qris');
    }

    public function test_admin_can_filter_users_by_role_and_search(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Bos Admin', 'email' => 'bos@kaeggie.test']);
        $otherAdmin = User::factory()->admin()->create(['name' => 'Staf Admin', 'email' => 'staf@kaeggie.test']);
        $customer = User::factory()->create(['name' => 'Siti Pembeli', 'email' => 'siti@kaeggie.test']);

        $this->actingAs($admin)
            ->get('/admin/users?role=user')
            ->assertOk()
            ->assertSee($customer->email)
            ->assertDontSee($otherAdmin->email);

        $this->actingAs($admin)
            ->get('/admin/users?role=admin')
            ->assertOk()
            ->assertSee($otherAdmin->email)
            ->assertDontSee($customer->email);

        $this->actingAs($admin)
            ->get('/admin/users?q=kaeggie.test&role=user')
            ->assertOk()
            ->assertSee($customer->email)
            ->assertDontSee($otherAdmin->email);
    }
}
