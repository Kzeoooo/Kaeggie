<?php

namespace App\Services;

use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\ShippingSetting;
use DomainException;

class ShippingService
{
    /**
     * Resolve all active shipping rate options for a destination (ordered by rate_per_kg asc).
     *
     * @return array<int, ShippingRate>
     */
    public function resolveRates(string $province, string $city): array
    {
        $normalizedProvince = trim($province);
        $normalizedCity = mb_strtolower(trim($city));

        $activeRates = ShippingRate::query()
            ->where('is_active', true)
            ->whereNotNull('rate_per_kg')
            ->where('rate_per_kg', '>', 0)
            ->whereRaw('LOWER(province) = ?', [mb_strtolower($normalizedProvince)])
            ->get();

        if ($activeRates->isEmpty()) {
            throw new DomainException('Pengiriman ke wilayah ini belum tersedia.');
        }

        // Group by (courier, service) and pick best match: longest matching city_keyword > province-level (null).
        $grouped = $activeRates->groupBy(fn (ShippingRate $r) => $r->courier . '|' . $r->service);
        $selected = [];

        foreach ($grouped as $candidates) {
            $keywordMatches = $candidates
                ->filter(function (ShippingRate $r) use ($normalizedCity) {
                    $kw = $r->city_keyword !== null ? mb_strtolower(trim($r->city_keyword)) : '';

                    return $kw !== '' && $normalizedCity !== '' && str_contains($normalizedCity, $kw);
                })
                ->sortByDesc(fn (ShippingRate $r) => mb_strlen(trim((string) $r->city_keyword)));

            if ($keywordMatches->isNotEmpty()) {
                $selected[] = $keywordMatches->first();
                continue;
            }

            $provinceLevel = $candidates->first(fn (ShippingRate $r) => $r->city_keyword === null || trim($r->city_keyword) === '');
            if ($provinceLevel) {
                $selected[] = $provinceLevel;
            }
        }

        if (empty($selected)) {
            throw new DomainException('Pengiriman ke wilayah ini belum tersedia.');
        }

        usort($selected, fn (ShippingRate $a, ShippingRate $b) => $a->rate_per_kg <=> $b->rate_per_kg);

        return $selected;
    }

    /**
     * Hitung ongkir JNE per provinsi dari Jakarta (Cakung).
     *
     * @param array<int, array{variant: ProductVariant, qty: int}> $items
     * @return array{
     *     rate: ShippingRate,
     *     options: array<int, array<string, mixed>>,
     *     actual_weight_g: int,
     *     volumetric_info_g: int,
     *     volumetric_used: bool,
     *     volumetric_incomplete: bool,
     *     chargeable_kg: int,
     *     rate_per_kg: int,
     *     handling_fee: int,
     *     free_shipping_applied: bool,
     *     shipping_cost: int,
     *     courier: string,
     *     service: string,
     *     etd: string|null
     * }
     */
    public function calculate(
        array $items,
        string $province,
        string $city,
        int $subtotal = 0,
        ?string $preferredService = null
    ): array {
        if (empty($items)) {
            throw new DomainException('Keranjang belanja kosong.');
        }

        $setting = ShippingSetting::current();
        $divisor = max(1, (int) $setting->volumetric_divisor);
        $toleranceG = max(0, (int) $setting->rounding_tolerance_g);
        $minKg = max(1, (int) $setting->min_chargeable_kg);
        $maxKg = max($minKg, (int) $setting->max_chargeable_kg);
        $handlingFee = max(0, (int) $setting->handling_fee);
        $freeShippingMin = $setting->free_shipping_min !== null ? (int) $setting->free_shipping_min : null;
        $useVolumetric = (bool) $setting->use_volumetric;

        $actualWeightG = 0;
        $volumetricKgTotal = 0.0;
        $volumetricIncomplete = false;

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
            } else {
                $volumetricIncomplete = true;
            }
        }

        $volumetricInfoG = (int) ceil($volumetricKgTotal * 1000);
        $volumetricUsed = $useVolumetric && $volumetricInfoG > $actualWeightG;
        $baseWeightG = $useVolumetric ? max($actualWeightG, $volumetricInfoG) : $actualWeightG;

        $wholeKg = intdiv($baseWeightG, 1000);
        $remainderG = $baseWeightG % 1000;
        // Toleransi pembulatan: hanya bulatkan ke atas jika kelebihan gram > rounding_tolerance_g
        $roundedKg = $remainderG > $toleranceG ? $wholeKg + 1 : $wholeKg;
        $chargeableKg = max($minKg, $roundedKg);

        if ($chargeableKg > $maxKg) {
            throw new DomainException("Total berat pengiriman melebihi batas maksimum ({$maxKg} kg).");
        }

        $rates = $this->resolveRates($province, $city);
        $freeShippingApplied = $freeShippingMin !== null && $subtotal >= $freeShippingMin;

        $options = [];
        foreach ($rates as $rateOption) {
            // Jika subtotal >= free_shipping_min, komponen tarif per kg dibebaskan namun handling_fee tetap berlaku.
            $rateComponent = $freeShippingApplied ? 0 : ($chargeableKg * (int) $rateOption->rate_per_kg);
            $cost = $rateComponent + $handlingFee;

            $options[] = [
                'rate_id' => $rateOption->id,
                'courier' => $rateOption->courier,
                'service' => $rateOption->service,
                'rate_per_kg' => (int) $rateOption->rate_per_kg,
                'shipping_cost' => $cost,
                'etd' => $rateOption->etd_label,
                'city_keyword' => $rateOption->city_keyword,
                'model' => $rateOption,
            ];
        }

        $chosen = $options[0];
        if ($preferredService !== null && trim($preferredService) !== '') {
            $normalizedService = strtoupper(trim($preferredService));
            foreach ($options as $opt) {
                if (strtoupper($opt['service']) === $normalizedService) {
                    $chosen = $opt;
                    break;
                }
            }
        }

        return [
            'rate' => $chosen['model'],
            'options' => array_map(fn ($opt) => [
                'rate_id' => $opt['rate_id'],
                'courier' => $opt['courier'],
                'service' => $opt['service'],
                'rate_per_kg' => $opt['rate_per_kg'],
                'shipping_cost' => $opt['shipping_cost'],
                'etd' => $opt['etd'],
                'city_keyword' => $opt['city_keyword'],
            ], $options),
            'actual_weight_g' => $actualWeightG,
            'volumetric_info_g' => $volumetricInfoG,
            'volumetric_used' => $volumetricUsed,
            'volumetric_incomplete' => $volumetricIncomplete,
            'chargeable_kg' => $chargeableKg,
            'rate_per_kg' => $chosen['rate_per_kg'],
            'handling_fee' => $handlingFee,
            'free_shipping_applied' => $freeShippingApplied,
            'shipping_cost' => $chosen['shipping_cost'],
            'courier' => $chosen['courier'],
            'service' => $chosen['service'],
            'etd' => $chosen['etd'],
        ];
    }
}
