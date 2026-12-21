<?php

namespace Tests\Feature;

use App\Services\CurrencyService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CurrencyServiceTest extends TestCase
{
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
}
