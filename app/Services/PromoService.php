<?php

namespace App\Services;

use App\Models\PromoEvent;
use App\Models\SizePreset;
use Illuminate\Support\Collection;

class PromoService
{
    /**
     * Get all currently active promo events with their preset prices eager-loaded.
     *
     * @return Collection<int, PromoEvent>
     */
    public function activeEvents(): Collection
    {
        return PromoEvent::with('prices.sizePreset')
            ->currentlyActive()
            ->get();
    }

    /**
     * Calculate discount and promo subtotal for a given cart summary items list and selected promo event.
     *
     * @param array<int, array{variant: \App\Models\ProductVariant, qty: int, unit_price: int, line_total: int}> $items
     * @return array{
     *     event: PromoEvent|null,
     *     subtotal: int,
     *     discount_amount: int,
     *     promo_subtotal: int,
     *     line_discounts: array<int, int>,
     *     description: string
     * }
     */
    public function calculate(array $items, ?PromoEvent $event, int $subtotal): array
    {
        if (! $event || ! $event->isCurrentlyActive() || $subtotal <= 0 || empty($items)) {
            return [
                'event' => null,
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'promo_subtotal' => $subtotal,
                'line_discounts' => [],
                'description' => '',
                'eligible' => false,
                'ineligible_reason' => '',
            ];
        }

        $discountAmount = 0;
        $lineDiscounts = [];
        $description = '';
        $eligible = true;
        $ineligibleReason = '';

        if ($event->type === PromoEvent::TYPE_PAY1GET3) {
            $totalQty = 0;
            foreach ($items as $item) {
                $totalQty += (int) $item['qty'];
            }

            if ($totalQty < 3) {
                $eligible = false;
                $ineligibleReason = "Minimal pembelian 3 pcs untuk promo Pay 1 Get 3 (saat ini {$totalQty} pcs).";

                return [
                    'event' => $event,
                    'subtotal' => $subtotal,
                    'discount_amount' => 0,
                    'promo_subtotal' => $subtotal,
                    'line_discounts' => [],
                    'description' => $ineligibleReason,
                    'eligible' => false,
                    'ineligible_reason' => $ineligibleReason,
                ];
            }

            $event->loadMissing('prices');
            $priceByPresetId = $event->prices->keyBy('size_preset_id');

            $presetCodeMap = SizePreset::pluck('id', 'code')
                ->mapWithKeys(fn ($id, $code) => [strtolower(trim((string) $code)) => (int) $id])
                ->all();

            $promoSubtotal = 0;

            foreach ($items as $item) {
                $variant = $item['variant'];
                $qty = (int) $item['qty'];
                $lineTotal = (int) $item['line_total'];

                $presetId = $variant->size_preset_id
                    ? (int) $variant->size_preset_id
                    : ($presetCodeMap[strtolower(trim((string) $variant->name))] ?? null);

                $priceRow = $presetId ? $priceByPresetId->get($presetId) : null;

                if (! $priceRow || (int) $priceRow->bundle_price <= 0) {
                    $promoSubtotal += $lineTotal;
                    $lineDiscounts[$variant->id] = 0;
                    continue;
                }

                $bundlePrice = (int) $priceRow->bundle_price;
                $unitPromoPrice = (int) round($bundlePrice / 3);
                $fullSets = intdiv($qty, 3);
                $remainder = $qty % 3;

                $linePromoTotal = ($fullSets * $bundlePrice) + ($remainder * $unitPromoPrice);
                // Promo never increases the price above normal line total.
                $effectiveLineTotal = min($lineTotal, $linePromoTotal);
                $lineDiscount = max(0, $lineTotal - $effectiveLineTotal);

                $promoSubtotal += $effectiveLineTotal;
                $lineDiscounts[$variant->id] = $lineDiscount;
                $discountAmount += $lineDiscount;
            }

            $description = 'Harga spesial Pay 1 Get 3 (kelipatan 3 pcs pakai harga paket, sisa/mix size pakai harga satuan promo).';
        } elseif ($event->type === PromoEvent::TYPE_TRADE_IN || $event->type === PromoEvent::TYPE_UNIT_PROMO) {
            $discountType = $event->discount_type;
            $discountValue = (int) $event->discount_value;

            if ($discountValue > 0 && $discountType === 'percent') {
                $pct = min(100, $discountValue);
                $discountAmount = (int) floor(($subtotal * $pct) / 100);
                $description = $event->type === PromoEvent::TYPE_TRADE_IN
                    ? "Diskon Trade-In {$pct}%."
                    : "Promo Satuan {$pct}%.";
            } elseif ($discountValue > 0 && $discountType === 'fixed') {
                $discountAmount = min($subtotal, $discountValue);
                $description = $event->type === PromoEvent::TYPE_TRADE_IN
                    ? 'Diskon Trade-In Rp ' . number_format($discountValue, 0, ',', '.') . '.'
                    : 'Promo Satuan Rp ' . number_format($discountValue, 0, ',', '.') . '.';
            }
        }

        $discountAmount = max(0, min($subtotal, $discountAmount));

        return [
            'event' => $event,
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'promo_subtotal' => $subtotal - $discountAmount,
            'line_discounts' => $lineDiscounts,
            'description' => $description,
            'eligible' => $eligible,
            'ineligible_reason' => $ineligibleReason,
        ];
    }

    /**
     * Compute discounted preview price for a single unit price under a unit_promo event.
     */
    public function discountedUnitPrice(int $price, ?PromoEvent $unitPromo): int
    {
        if (! $unitPromo || $unitPromo->type !== PromoEvent::TYPE_UNIT_PROMO || ! $unitPromo->isCurrentlyActive()) {
            return $price;
        }

        $value = (int) $unitPromo->discount_value;
        if ($value <= 0) {
            return $price;
        }

        if ($unitPromo->discount_type === 'percent') {
            $pct = min(100, $value);
            return max(0, $price - (int) floor(($price * $pct) / 100));
        }

        if ($unitPromo->discount_type === 'fixed') {
            return max(0, $price - $value);
        }

        return $price;
    }

    /**
     * Serialize active events for Alpine on the checkout page.
     *
     * @param array<int, array{variant: \App\Models\ProductVariant, qty: int, unit_price: int, line_total: int}> $items
     * @return array<int, array<string, mixed>>
     */
    public function serializeForCheckout(array $items, int $subtotal): array
    {
        return $this->activeEvents()->map(function (PromoEvent $event) use ($items, $subtotal) {
            $calc = $this->calculate($items, $event, $subtotal);

            return [
                'id' => $event->id,
                'name' => $event->name,
                'type' => $event->type,
                'type_label' => $event->type_label,
                'badge_label' => $event->badge_label,
                'summary' => $event->formatDiscountSummary(),
                'description' => $event->description ?: $calc['description'],
                'requires_trade_in_photo' => $event->type === PromoEvent::TYPE_TRADE_IN,
                'discount_amount' => $calc['discount_amount'],
                'promo_subtotal' => $calc['promo_subtotal'],
                'eligible' => (bool) ($calc['eligible'] ?? true),
                'ineligible_reason' => (string) ($calc['ineligible_reason'] ?? ''),
            ];
        })->values()->all();
    }
}
