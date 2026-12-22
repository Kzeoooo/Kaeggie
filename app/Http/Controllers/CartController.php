<?php

namespace App\Http\Controllers;

use App\Models\ProductVariant;
use Illuminate\Http\Request;

class CartController extends Controller
{
    private const SESSION_KEY = 'cart_v2';

    public function index(Request $request)
    {
        $request->session()->forget('cart');
        $cart = $request->session()->get(self::SESSION_KEY, []);
        $items = [];
        $total = 0;

        foreach ($cart as $variantId => $qty) {
            $variant = ProductVariant::with('product')->find($variantId);
            if (! $variant || ! $variant->is_active || ! $variant->product) {
                continue;
            }

            $qty = (int) $qty;
            $unitPrice = (int) $variant->price;
            $items[] = [
                'variant' => $variant,
                'product' => $variant->product,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'subtotal' => $unitPrice * $qty,
            ];
            $total += $unitPrice * $qty;
        }

        return view('cart.index', compact('items', 'total'));
    }

    public function add(Request $request)
    {
        $request->session()->forget('cart');

        $request->validate([
            'variant_id' => 'required|integer|exists:product_variants,id',
            'qty' => 'nullable|integer|min:1|max:99',
        ], [
            'qty.max' => 'Jumlah maksimal per varian adalah 99.',
        ]);

        $variantId = (int) $request->variant_id;
        $variant = ProductVariant::with('product')->findOrFail($variantId);

        if (! $variant->is_active || ! $variant->product) {
            return redirect()->back()->withErrors('Varian produk yang dipilih tidak tersedia.');
        }

        if ((int) $variant->stock <= 0) {
            return redirect()->back()->withErrors(
                'Stok "' . $variant->product->name . ' - ' . $variant->name . '" sedang habis.'
            );
        }

        $qty = max(1, (int) ($request->qty ?? 1));
        $cart = $request->session()->get(self::SESSION_KEY, []);
        $newQty = ((int) ($cart[$variantId] ?? 0)) + $qty;

        if ($newQty > 99) {
            return redirect()->back()->withErrors('Jumlah maksimal per varian di keranjang adalah 99.');
        }

        if ($newQty > (int) $variant->stock) {
            return redirect()->back()->withErrors('Jumlah melebihi stok tersedia (' . $variant->stock . ').');
        }

        $cart[$variantId] = $newQty;
        $request->session()->put(self::SESSION_KEY, $cart);

        return redirect()->back()->with('success', 'Product added to cart');
    }

    public function update(Request $request)
    {
        $request->session()->forget('cart');

        $request->validate([
            'variant_id' => 'required|integer|exists:product_variants,id',
            'qty' => 'required|integer|min:0|max:99',
        ], [
            'qty.max' => 'Jumlah maksimal per varian adalah 99.',
        ]);

        $variantId = (int) $request->variant_id;
        $qty = (int) $request->qty;

        $cart = $request->session()->get(self::SESSION_KEY, []);
        if ($qty <= 0) {
            unset($cart[$variantId]);
        } else {
            $variant = ProductVariant::findOrFail($variantId);
            if (! $variant->is_active) {
                unset($cart[$variantId]);
                $request->session()->put(self::SESSION_KEY, $cart);

                return redirect()->route('cart.index')->withErrors('Varian produk sudah tidak aktif.');
            }
            if ($qty > (int) $variant->stock) {
                return redirect()->route('cart.index')->withErrors('Jumlah melebihi stok tersedia (' . $variant->stock . ').');
            }
            $cart[$variantId] = $qty;
        }
        $request->session()->put(self::SESSION_KEY, $cart);

        return redirect()->route('cart.index')->with('success', 'Cart updated');
    }

    public function remove(Request $request)
    {
        $request->session()->forget('cart');

        $request->validate(['variant_id' => 'required|integer|exists:product_variants,id']);
        $variantId = (int) $request->variant_id;
        $cart = $request->session()->get(self::SESSION_KEY, []);
        unset($cart[$variantId]);
        $request->session()->put(self::SESSION_KEY, $cart);

        return redirect()->route('cart.index')->with('success', 'Item removed');
    }
}
