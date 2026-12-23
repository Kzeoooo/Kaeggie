<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\BiteshipService;
use App\Services\CartSummary;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BiteshipServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config([
            'services.biteship.key' => 'test-biteship-key',
            'services.biteship.base_url' => 'https://api.biteship.com',
            'services.biteship.origin_area_id' => 'IDNP6IDNC148IDND843IDZ13910',
            'services.biteship.couriers' => 'jne',
            'shipping.send_dimensions' => false,
        ]);
    }

    private function sampleCartItems(int $weightG = 650): array
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'name' => 'Hugging Pillow']);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'M',
            'price' => 190000,
            'stock' => 10,
            'pack_weight_g' => $weightG,
            'pack_length_cm' => 30,
            'pack_width_cm' => 20,
            'pack_height_cm' => 10,
        ]);

        return app(CartSummary::class)->build([$variant->id => 2])['items'];
    }

    public function test_search_areas_success_and_caching(): void
    {
        Http::fake([
            'https://api.biteship.com/v1/maps/areas*' => Http::response([
                'success' => true,
                'areas' => [
                    [
                        'id' => 'IDNP6IDNC148IDND843IDZ12250',
                        'name' => 'Pesanggrahan, Jakarta Selatan, DKI Jakarta. 12250',
                        'postal_code' => 12250,
                        'administrative_division_level_1_name' => 'DKI Jakarta',
                        'administrative_division_level_2_name' => 'Jakarta Selatan',
                        'administrative_division_level_3_name' => 'Pesanggrahan',
                    ],
                ],
            ], 200),
        ]);

        $service = app(BiteshipService::class);
        $first = $service->searchAreas('Pesanggrahan');
        $second = $service->searchAreas('Pesanggrahan');

        $this->assertCount(1, $first);
        $this->assertSame('IDNP6IDNC148IDND843IDZ12250', $first[0]['id']);
        $this->assertSame('12250', $first[0]['postal_code']);
        $this->assertSame($first, $second);
        Http::assertSentCount(1);
    }

    public function test_jne_rates_success_without_dimensions_and_caches_result(): void
    {
        Http::fake([
            'https://api.biteship.com/v1/rates/couriers' => Http::response([
                'success' => true,
                'pricing' => [
                    [
                        'courier_code' => 'jne',
                        'courier_name' => 'JNE',
                        'courier_service_code' => 'yes',
                        'courier_service_name' => 'Yakin Esok Sampai',
                        'duration' => '1 day',
                        'price' => 36000,
                    ],
                    [
                        'courier_code' => 'jne',
                        'courier_name' => 'JNE',
                        'courier_service_code' => 'reg',
                        'courier_service_name' => 'Reguler',
                        'duration' => '1 - 2 days',
                        'price' => 18000,
                    ],
                ],
            ], 200),
        ]);

        $items = $this->sampleCartItems();
        $service = app(BiteshipService::class);
        $rates = $service->jneRates('IDNP6IDNC148IDND843IDZ12250', $items);
        $cachedRates = $service->jneRates('IDNP6IDNC148IDND843IDZ12250', $items);

        $this->assertCount(2, $rates);
        $this->assertSame('reg', $rates[0]['service_code']);
        $this->assertSame(18000, $rates[0]['price']);
        $this->assertSame($rates, $cachedRates);
        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            $body = $request->data();
            $item = $body['items'][0];

            return ! array_key_exists('length', $item)
                && ! array_key_exists('width', $item)
                && ! array_key_exists('height', $item)
                && $item['weight'] === 650
                && $item['quantity'] === 2;
        });
    }

    public function test_jne_rates_returns_empty_when_pricing_empty(): void
    {
        Http::fake([
            'https://api.biteship.com/v1/rates/couriers' => Http::response([
                'success' => true,
                'pricing' => [],
            ], 200),
        ]);

        $rates = app(BiteshipService::class)->jneRates('DEST-EMPTY', $this->sampleCartItems());
        $this->assertSame([], $rates);
    }

    public function test_jne_rates_handles_timeout_and_http_errors(): void
    {
        Http::fake([
            'https://api.biteship.com/v1/rates/couriers' => fn () => throw new ConnectionException('Timed out'),
        ]);

        try {
            app(BiteshipService::class)->jneRates('DEST-TIMEOUT', $this->sampleCartItems());
            $this->fail('Expected DomainException on timeout');
        } catch (DomainException $e) {
            $this->assertStringContainsString('sibuk', $e->getMessage());
        }

        Http::fake([
            'https://api.biteship.com/v1/rates/couriers' => Http::response(['error' => 'Server Error'], 500),
        ]);

        $this->expectException(DomainException::class);
        app(BiteshipService::class)->jneRates('DEST-500', $this->sampleCartItems());
    }

    public function test_missing_config_blocks_requests_without_calling_http(): void
    {
        Http::fake();
        config(['services.biteship.key' => '', 'services.biteship.origin_area_id' => '']);

        $this->assertFalse(app(BiteshipService::class)->isConfigured());

        try {
            app(BiteshipService::class)->jneRates('DEST-1', $this->sampleCartItems());
            $this->fail('Expected DomainException when config missing');
        } catch (DomainException $e) {
            $this->assertStringContainsString('tidak tersedia', $e->getMessage());
        }

        Http::assertNothingSent();
    }
}
