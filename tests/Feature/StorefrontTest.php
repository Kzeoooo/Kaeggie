<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_page_displays_kaeggie_branding(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Kaeggie');
    }

    public function test_products_index_and_search_filter_work(): void
    {
        $category = Category::create([
            'name' => 'Sleep Gear',
            'slug' => 'sleep-gear',
        ]);

        Product::create([
            'name' => 'Magic Pillow',
            'slug' => 'magic-pillow',
            'description' => 'Ergonomic baby pillow',
            'price' => 249000,
            'category_id' => $category->id,
        ]);

        Product::create([
            'name' => 'Nursery Night Lamp',
            'slug' => 'nursery-night-lamp',
            'description' => 'Warm nursery lamp',
            'price' => 179000,
            'category_id' => $category->id,
        ]);

        $response = $this->get('/products?q=Magic');

        $response->assertOk();
        $response->assertSee('Magic Pillow');
        $response->assertDontSee('Nursery Night Lamp');
    }

    public function test_product_detail_and_category_pages_render(): void
    {
        $category = Category::create([
            'name' => 'Hugging Series',
            'slug' => 'hugging-series',
        ]);

        $product = Product::create([
            'name' => 'Hugging Pillow Teether',
            'slug' => 'hugging-pillow-teether',
            'description' => 'Soft hugging pillow with silicone teether',
            'price' => 299000,
            'category_id' => $category->id,
        ]);

        $this->get('/products')
            ->assertOk()
            ->assertSee(route('products.show', $product->slug), false);

        $this->get('/products/' . $product->slug)
            ->assertOk()
            ->assertSee('Hugging Pillow Teether');

        $this->get('/categories')
            ->assertOk()
            ->assertSee('Hugging Series');

        $this->get('/categories/' . $category->slug)
            ->assertOk()
            ->assertSee('Hugging Pillow Teether')
            ->assertSee(route('products.show', $product->slug), false);
    }

    public function test_currency_can_be_updated_in_session(): void
    {
        $response = $this->from('/products')->post('/set-currency', [
            'currency' => 'USD',
        ]);

        $response->assertRedirect('/products');
        $response->assertSessionHas('currency', 'USD');
    }

    public function test_public_api_products_and_categories_return_json(): void
    {
        $category = Category::create([
            'name' => 'Nursery',
            'slug' => 'nursery',
        ]);

        Product::create([
            'name' => 'Kaeggie Magic Pillow',
            'slug' => 'kaeggie-magic-pillow',
            'description' => 'Soft pillow',
            'price' => 250000,
            'category_id' => $category->id,
        ]);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'nursery']);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'kaeggie-magic-pillow']);
    }

    public function test_authenticated_user_can_view_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Kaeggie');
    }
}
