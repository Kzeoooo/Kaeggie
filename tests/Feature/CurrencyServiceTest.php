<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CurrencyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CurrencyServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_currency_service_returns_safe_fallback_when_api_fails(): void
    {
        Cache::flush();

        Http::fake([
            'https://api.frankfurter.app/*' => Http::response([], 500),
        ]);

        $service = app(CurrencyService::class);
        $result = $service->getRate('USD');

        $this->assertFalse($result['success']);
        $this->assertSame(0.000064, $result['rate']);
        $this->assertSame('API gagal, menggunakan kurs lokal', $result['message']);
    }

    public function test_currency_demo_uses_variant_price_from(): void
    {
        $product = Product::factory()->create([
            'name' => 'Hugging Pillow Demo',
            'price' => 999999, // legacy column must be ignored
        ]);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'S',
            'price' => 150000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->get('/currency-demo?currency=IDR')
            ->assertOk()
            ->assertSee('Rp150.000')
            ->assertDontSee('999.999');
    }
}
