<?php

namespace App\Services;

use App\Models\ProductVariant;
use Illuminate\Http\Request;

class CartSummary
{
    public const SESSION_KEY = 'cart_v2';

    /**
     * Build a unified cart summary from the session cart map [variant_id => qty].
     *
     * @param array<int|string, int|string> $cart
     * @return array{
     *     items: array<int, array{
     *         variant: ProductVariant,
     *         product: \App\Models\Product,
     *         qty: int,
     *         unit_price: int,
     *         line_total: int,
     *         subtotal: int,
     *         weight_g: int
     *     }>,
     *     subtotal: int,
     *     total_qty: int,
     *     total_weight_g: int,
     *     removed: array<int, array{variant_id: int, label: string, qty: int, reason: string}>
     * }
     */
    public function build(array $cart): array
    {
        $items = [];
        $removed = [];
        $subtotal = 0;
        $totalQty = 0;
        $totalWeightG = 0;

        if (empty($cart)) {
            return [
                'items' => [],
                'subtotal' => 0,
                'total_qty' => 0,
                'total_weight_g' => 0,
                'removed' => [],
            ];
        }

        $variantIds = array_values(array_unique(array_map('intval', array_keys($cart))));
        $variants = ProductVariant::with(['product', 'sizePreset'])
            ->whereIn('id', $variantIds)
            ->get()
            ->keyBy('id');

        foreach ($cart as $rawVariantId => $rawQty) {
            $variantId = (int) $rawVariantId;
            $qty = (int) $rawQty;

            if ($qty <= 0) {
                continue;
            }

            /** @var ProductVariant|null $variant */
            $variant = $variants->get($variantId);

            if (! $variant || ! $variant->product) {
                $removed[] = [
                    'variant_id' => $variantId,
                    'label' => "Varian #{$variantId}",
                    'qty' => $qty,
                    'reason' => 'Produk atau varian sudah tidak tersedia.',
                ];
                continue;
            }

            $label = trim($variant->product->name . ' - ' . $variant->name);

            if (! $variant->is_active) {
                $removed[] = [
                    'variant_id' => $variantId,
                    'label' => $label,
                    'qty' => $qty,
                    'reason' => 'Varian produk sudah tidak aktif.',
                ];
                continue;
            }

            $stock = (int) $variant->stock;
            if ($stock <= 0) {
                $removed[] = [
                    'variant_id' => $variantId,
                    'label' => $label,
                    'qty' => $qty,
                    'reason' => 'Stok varian sedang habis.',
                ];
                continue;
            }

            if ($qty > $stock) {
                $removed[] = [
                    'variant_id' => $variantId,
                    'label' => $label,
                    'qty' => $qty - $stock,
                    'reason' => "Jumlah melebihi stok tersedia ({$stock}).",
                ];
                $qty = $stock;
            }

            if ($qty > 99) {
                $removed[] = [
                    'variant_id' => $variantId,
                    'label' => $label,
                    'qty' => $qty - 99,
                    'reason' => 'Jumlah maksimal per varian adalah 99.',
                ];
                $qty = 99;
            }

            $unitPrice = (int) $variant->price;
            $lineTotal = $unitPrice * $qty;
            $weightG = (int) ($variant->effective_pack_weight_g ?? 0) * $qty;

            $items[] = [
                'variant' => $variant,
                'product' => $variant->product,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
                'subtotal' => $lineTotal,
                'weight_g' => $weightG,
            ];

            $subtotal += $lineTotal;
            $totalQty += $qty;
            $totalWeightG += $weightG;
        }

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'total_qty' => $totalQty,
            'total_weight_g' => $totalWeightG,
            'removed' => $removed,
        ];
    }

    /**
     * @return array{
     *     items: array<int, array<string, mixed>>,
     *     subtotal: int,
     *     total_qty: int,
     *     total_weight_g: int,
     *     removed: array<int, array<string, mixed>>
     * }
     */
    public function fromSession(Request $request): array
    {
        $cart = $request->session()->get(self::SESSION_KEY, []);

        return $this->build(is_array($cart) ? $cart : []);
    }
}
