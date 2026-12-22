<?php

namespace App\Http\Controllers;

use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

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

        $validator = Validator::make($request->all(), [
            'variant_id' => 'required|integer|exists:product_variants,id',
            'qty' => 'nullable|integer|min:1|max:99',
        ], [
            'qty.max' => 'Jumlah maksimal per varian adalah 99.',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $validator->errors()->first(),
                ], 422);
            }

            return redirect()->back()->withErrors($validator)->withInput();
        }

        $errorResponse = function (string $message) use ($request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->back()->withErrors($message);
        };

        $variantId = (int) $request->variant_id;
        $variant = ProductVariant::with('product')->findOrFail($variantId);

        if (! $variant->is_active || ! $variant->product) {
            return $errorResponse('Varian produk yang dipilih tidak tersedia.');
        }

        if ((int) $variant->stock <= 0) {
            return $errorResponse(
                'Stok "' . $variant->product->name . ' - ' . $variant->name . '" sedang habis.'
            );
        }

        $qty = max(1, (int) ($request->qty ?? 1));
        $cart = $request->session()->get(self::SESSION_KEY, []);
        $newQty = ((int) ($cart[$variantId] ?? 0)) + $qty;

        if ($newQty > 99) {
            return $errorResponse('Jumlah maksimal per varian di keranjang adalah 99.');
        }

        if ($newQty > (int) $variant->stock) {
            return $errorResponse('Jumlah melebihi stok tersedia (' . $variant->stock . ').');
        }

        $cart[$variantId] = $newQty;
        $request->session()->put(self::SESSION_KEY, $cart);

        $cartCount = array_sum(array_map('intval', $cart));
        $remainingAddable = max(0, (int) $variant->stock - $newQty);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Ditambahkan ke keranjang',
                'cart_count' => $cartCount,
                'cart_url' => route('cart.index'),
                'item' => [
                    'product_name' => $variant->product->name,
                    'variant_name' => $variant->name,
                    'qty_added' => $qty,
                    'qty_in_cart' => $newQty,
                    'remaining_addable' => $remainingAddable,
                    'image_url' => $variant->image_url,
                ],
            ]);
        }

        return redirect()->back()->with('cart_added', [
            'product_name' => $variant->product->name,
            'variant_name' => $variant->name,
            'qty_added' => $qty,
            'qty_in_cart' => $newQty,
            'image_url' => $variant->image_url,
            'cart_count' => $cartCount,
        ]);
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
