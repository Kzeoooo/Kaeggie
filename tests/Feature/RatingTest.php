<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_guest_cannot_submit_rating(): void
    {
        $product = $this->createProduct();

        $this->post(route('products.ratings.store', $product), [
            'rating' => 5,
            'comment' => 'Sangat nyaman',
        ])->assertRedirect('/login');
    }

    public function test_authenticated_user_can_submit_rating_and_cannot_duplicate(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->actingAs($user)
            ->from(route('products.show', $product))
            ->post(route('products.ratings.store', $product), [
                'rating' => 5,
                'comment' => 'Lembut sekali untuk si kecil!',
            ])
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('ratings', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'rating' => 5,
        ]);

        // Duplicate rating by same user for same product is rejected
        $this->actingAs($user)
            ->from(route('products.show', $product))
            ->post(route('products.ratings.store', $product), [
                'rating' => 4,
                'comment' => 'Ulasan kedua',
            ])
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHasErrors();

        $this->assertSame(1, Rating::where('product_id', $product->id)->count());

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Lembut sekali untuk si kecil!');
    }

    public function test_rating_must_be_between_1_and_5(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->actingAs($user)
            ->post(route('products.ratings.store', $product), [
                'rating' => 6,
            ])
            ->assertSessionHasErrors('rating');
    }
}
