<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class CurrencyService
{
    public function getAllowedCurrencies(): array
    {
        return ['IDR', 'USD', 'EUR', 'JPY'];
    }

    public function getCurrentCurrency(): string
    {
        return session('currency', 'IDR');
    }

    public function getRate(string $currency): array
    {
        if ($currency === 'IDR') {
            return [
                'success' => true,
                'rate' => 1,
                'message' => null,
            ];
        }

        return Cache::remember("currency_rate_{$currency}", now()->addHour(), function () use ($currency) {
            try {
                $response = Http::timeout(3)->get('https://api.frankfurter.app/latest', [
                    'from' => 'IDR',
                    'to' => $currency,
                ]);

                if ($response->successful()) {
                    $data = $response->json();

                    return [
                        'success' => true,
                        'rate' => $data['rates'][$currency] ?? 1,
                        'message' => null,
                    ];
                }
            } catch (\Throwable $e) {
                // masuk fallback
            }

            // Fallback manual saat API eksternal gagal
            $fallbackRates = [
                'USD' => 0.000064,
                'EUR' => 0.000059,
                'JPY' => 0.0093,
            ];

            return [
                'success' => false,
                'rate' => $fallbackRates[$currency] ?? 1,
                'message' => 'API gagal, menggunakan kurs lokal',
            ];
        });
    }
}
