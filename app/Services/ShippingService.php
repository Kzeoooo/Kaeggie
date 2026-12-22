<?php

namespace App\Services;

use App\Models\ProductVariant;
use App\Models\ShippingZone;
use Database\Seeders\ShippingZoneSeeder;
use DomainException;

class ShippingService
{
    private const JABODETABEK_CITIES = [
        'jakarta',
        'bogor',
        'depok',
        'tangerang',
        'bekasi',
    ];

    public function resolveZone(string $province, string $city): ShippingZone
    {
        if (ShippingZone::count() === 0) {
            (new ShippingZoneSeeder())->run();
        }

        $normalizedProvince = trim($province);
        $normalizedCity = mb_strtolower(trim($city));

        if ($this->isJabodetabek($normalizedProvince, $normalizedCity)) {
            $jabodetabek = ShippingZone::where('slug', 'jabodetabek')
                ->where('is_active', true)
                ->first();

            if ($jabodetabek) {
                return $jabodetabek;
            }
        }

        $activeZones = ShippingZone::where('is_active', true)->get();
        foreach ($activeZones as $zone) {
            $provinces = is_array($zone->provinces) ? $zone->provinces : [];
            foreach ($provinces as $zoneProvince) {
                if (strcasecmp($zoneProvince, $normalizedProvince) === 0) {
                    return $zone;
                }
            }
        }

        throw new DomainException('Zona pengiriman untuk tujuan tersebut tidak tersedia.');
    }

    /**
     * Hitung ongkir JNE REG dari Jakarta untuk satu paket gabungan.
     *
     * @param array<int, array{variant: ProductVariant, qty: int}> $items
     * @return array{
     *     zone: ShippingZone,
     *     actual_weight_g: int,
     *     volumetric_weight_g: int,
     *     chargeable_kg: int,
     *     shipping_cost: int,
     *     courier: string,
     *     service: string,
     *     etd: string
     * }
     */
    public function calculate(array $items, string $province, string $city): array
    {
        if (empty($items)) {
            throw new DomainException('Keranjang belanja kosong.');
        }

        $divisor = max(1, (int) config('shipping.volumetric_divisor', 6000));
        $minKg = max(1, (int) config('shipping.min_chargeable_kg', 1));
        $maxKg = max($minKg, (int) config('shipping.max_chargeable_kg', 100));

        $actualWeightG = 0;
        $volumetricKgTotal = 0.0;

        foreach ($items as $row) {
            /** @var ProductVariant $variant */
            $variant = $row['variant'];
            $qty = max(1, (int) $row['qty']);

            if (! $variant->hasCompleteShippingDimensions()) {
                throw new DomainException(
                    'Maaf, salah satu produk belum memiliki data berat pengiriman yang lengkap.'
                );
            }

            $actualWeightG += (int) $variant->effective_pack_weight_g * $qty;
            $packLength = (int) ($variant->effective_pack_length_cm ?? 0);
            $packWidth = (int) ($variant->effective_pack_width_cm ?? 0);
            $packHeight = (int) ($variant->effective_pack_height_cm ?? 0);
            if ($packLength > 0 && $packWidth > 0 && $packHeight > 0) {
                $itemVolKg = ($packLength * $packWidth * $packHeight) / $divisor;
                $volumetricKgTotal += $itemVolKg * $qty;
            }
        }

        $volumetricWeightG = (int) ceil($volumetricKgTotal * 1000);
        $actualKgTotal = $actualWeightG / 1000;
        $chargeableKg = max($minKg, (int) ceil(max($actualKgTotal, $volumetricKgTotal)));

        if ($chargeableKg > $maxKg) {
            throw new DomainException("Total berat pengiriman melebihi batas maksimum ({$maxKg} kg).");
        }

        $zone = $this->resolveZone($province, $city);
        $shippingCost = $chargeableKg * (int) $zone->rate_per_kg;

        return [
            'zone' => $zone,
            'actual_weight_g' => $actualWeightG,
            'volumetric_weight_g' => $volumetricWeightG,
            'chargeable_kg' => $chargeableKg,
            'shipping_cost' => $shippingCost,
            'courier' => $zone->courier,
            'service' => $zone->service,
            'etd' => "{$zone->etd_min_days}-{$zone->etd_max_days} hari",
        ];
    }

    private function isJabodetabek(string $province, string $cityLower): bool
    {
        if (strcasecmp($province, 'DKI Jakarta') === 0) {
            return true;
        }

        if (strcasecmp($province, 'Jawa Barat') !== 0 && strcasecmp($province, 'Banten') !== 0) {
            return false;
        }

        foreach (self::JABODETABEK_CITIES as $keyword) {
            if (str_contains($cityLower, $keyword)) {
                return true;
            }
        }

        return false;
    }
}
