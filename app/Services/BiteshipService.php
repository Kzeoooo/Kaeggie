<?php

namespace App\Services;

use App\Models\ProductVariant;
use DomainException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BiteshipService
{
    public const AREA_CACHE_TTL_SECONDS = 86400; // 1 hari
    public const RATES_CACHE_TTL_SECONDS = 600;  // 10 menit
    public const HTTP_TIMEOUT_SECONDS = 20;
    public const HTTP_CONNECT_TIMEOUT_SECONDS = 15;

    private function apiKey(): string
    {
        return trim((string) config('services.biteship.key', ''));
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.biteship.base_url', 'https://api.biteship.com'), '/');
    }

    private function originAreaId(): string
    {
        return trim((string) config('services.biteship.origin_area_id', ''));
    }

    private function couriers(): string
    {
        $couriers = trim((string) config('services.biteship.couriers', 'jne'));

        return $couriers !== '' ? $couriers : 'jne';
    }

    public function isConfigured(): bool
    {
        return $this->apiKey() !== '' && $this->originAreaId() !== '';
    }

    private function httpClient(): \Illuminate\Http\Client\PendingRequest
    {
        $client = Http::connectTimeout(self::HTTP_CONNECT_TIMEOUT_SECONDS)
            ->timeout(self::HTTP_TIMEOUT_SECONDS)
            ->withHeaders([
                'Authorization' => $this->apiKey(),
                'Accept' => 'application/json',
            ]);

        $options = [
            'curl' => [
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            ],
        ];

        $caPath = base_path('vendor/midtrans/midtrans-php/data/cacert.pem');
        if (empty(ini_get('curl.cainfo')) && empty(ini_get('openssl.cafile')) && file_exists($caPath)) {
            $options['verify'] = $caPath;
        }

        return $client->withOptions($options);
    }

    /**
     * Search Indonesian areas via Biteship Maps API.
     *
     * @return array<int, array{id: string, name: string, postal_code: string|null, province: string|null, city: string|null, district: string|null}>
     */
    public function searchAreas(string $query): array
    {
        $q = trim($query);
        if (mb_strlen($q) < 3) {
            return [];
        }

        if ($this->apiKey() === '') {
            Log::warning('Biteship API key is not configured for area search.');
            throw new DomainException('Layanan pencarian alamat sedang tidak tersedia.');
        }

        $cacheKey = 'biteship:areas:' . sha1(mb_strtolower($q));
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = $this->httpClient()
                ->get($this->baseUrl() . '/v1/maps/areas', [
                    'countries' => 'ID',
                    'input' => $q,
                    'type' => 'single',
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Biteship searchAreas timeout/connection error', [
                'query' => $q,
                'error' => $e->getMessage(),
            ]);
            throw new DomainException('Layanan pengiriman sedang sibuk. Silakan coba lagi.');
        }

        if (! $response->successful()) {
            Log::warning('Biteship searchAreas HTTP error', [
                'status' => $response->status(),
                'query' => $q,
            ]);
            throw new DomainException('Layanan pencarian alamat sedang tidak tersedia.');
        }

        $data = $response->json();
        if (! is_array($data) || empty($data['success']) || ! is_array($data['areas'] ?? null)) {
            return [];
        }

        $areas = [];
        foreach ($data['areas'] as $row) {
            if (empty($row['id']) || empty($row['name'])) {
                continue;
            }
            $areas[] = [
                'id' => (string) $row['id'],
                'name' => (string) $row['name'],
                'postal_code' => isset($row['postal_code']) ? (string) $row['postal_code'] : null,
                'province' => isset($row['administrative_division_level_1_name']) ? (string) $row['administrative_division_level_1_name'] : null,
                'city' => isset($row['administrative_division_level_2_name']) ? (string) $row['administrative_division_level_2_name'] : null,
                'district' => isset($row['administrative_division_level_3_name']) ? (string) $row['administrative_division_level_3_name'] : null,
            ];
        }

        Cache::put($cacheKey, $areas, self::AREA_CACHE_TTL_SECONDS);

        return $areas;
    }

    /**
     * Fetch JNE shipping rates via Biteship Rates API using CartSummary items.
     *
     * @param array<int, array{variant: ProductVariant, product: \App\Models\Product, qty: int, unit_price: int}> $cartItems
     * @return array<int, array{courier_code: string, courier_name: string, service_code: string, service_name: string, price: int, etd: string|null}>
     */
    public function jneRates(string $destinationAreaId, array $cartItems): array
    {
        $destId = trim($destinationAreaId);
        if ($destId === '') {
            throw new DomainException('Silakan pilih alamat tujuan pengiriman.');
        }

        if (! $this->isConfigured()) {
            Log::warning('Biteship credentials or origin_area_id are not configured.');
            throw new DomainException('Layanan ongkos kirim sedang tidak tersedia.');
        }

        if (empty($cartItems)) {
            throw new DomainException('Keranjang belanja kosong.');
        }

        $sendDimensions = (bool) config('shipping.send_dimensions', false);
        $itemsPayload = [];

        foreach ($cartItems as $row) {
            /** @var ProductVariant $variant */
            $variant = $row['variant'];
            $qty = max(1, (int) $row['qty']);
            $weightG = (int) ($variant->effective_pack_weight_g ?? 0);

            if ($weightG <= 0) {
                throw new DomainException('Maaf, salah satu produk belum memiliki data berat pengiriman yang lengkap.');
            }

            $itemName = trim(($row['product']->name ?? 'Produk') . ' - ' . $variant->name);
            $item = [
                'name' => Str::limit($itemName, 50, ''),
                'value' => (int) $row['unit_price'],
                'weight' => $weightG,
                'quantity' => $qty,
            ];

            if ($sendDimensions) {
                $l = (int) ($variant->effective_pack_length_cm ?? 0);
                $w = (int) ($variant->effective_pack_width_cm ?? 0);
                $h = (int) ($variant->effective_pack_height_cm ?? 0);
                if ($l > 0 && $w > 0 && $h > 0) {
                    $item['length'] = $l;
                    $item['width'] = $w;
                    $item['height'] = $h;
                }
            }

            $itemsPayload[] = $item;
        }

        $cacheKey = 'biteship:rates:' . sha1(json_encode([
            'origin' => $this->originAreaId(),
            'dest' => $destId,
            'couriers' => $this->couriers(),
            'items' => $itemsPayload,
        ]));

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = $this->httpClient()
                ->asJson()
                ->post($this->baseUrl() . '/v1/rates/couriers', [
                    'origin_area_id' => $this->originAreaId(),
                    'destination_area_id' => $destId,
                    'couriers' => $this->couriers(),
                    'items' => $itemsPayload,
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Biteship jneRates timeout/connection error', [
                'destination_area_id' => $destId,
                'error' => $e->getMessage(),
            ]);
            throw new DomainException('Layanan ongkos kirim sedang sibuk. Silakan coba lagi.');
        }

        if (! $response->successful()) {
            Log::warning('Biteship jneRates HTTP error', [
                'status' => $response->status(),
                'destination_area_id' => $destId,
            ]);
            throw new DomainException('Ongkos kirim tidak dapat dihitung saat ini.');
        }

        $data = $response->json();
        if (! is_array($data) || empty($data['success']) || ! is_array($data['pricing'] ?? null)) {
            return [];
        }

        $options = [];
        foreach ($data['pricing'] as $row) {
            $serviceCode = (string) ($row['courier_service_code'] ?? $row['service_code'] ?? '');
            $price = isset($row['price']) ? (int) $row['price'] : (isset($row['cost']) ? (int) $row['cost'] : 0);
            if ($serviceCode === '' || $price <= 0) {
                continue;
            }

            $options[] = [
                'courier_code' => strtolower((string) ($row['courier_code'] ?? $row['company'] ?? 'jne')),
                'courier_name' => (string) ($row['courier_name'] ?? 'JNE'),
                'service_code' => strtolower($serviceCode),
                'service_name' => (string) ($row['courier_service_name'] ?? $row['service_name'] ?? strtoupper($serviceCode)),
                'price' => $price,
                'etd' => isset($row['duration']) ? (string) $row['duration'] : null,
            ];
        }

        usort($options, fn ($a, $b) => $a['price'] <=> $b['price']);

        Cache::put($cacheKey, $options, self::RATES_CACHE_TTL_SECONDS);

        return $options;
    }
}
