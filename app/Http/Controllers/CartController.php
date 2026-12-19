<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $cart = $request->session()->get('cart', []);
        $items = [];
        $total = 0;

        foreach ($cart as $productId => $qty) {
            $product = Product::find($productId);
            if (! $product) {
                continue;
            }
            $items[] = ['product' => $product, 'qty' => $qty];
            $total += ($product->price ?? 0) * $qty;
        }

        return view('cart.index', compact('items', 'total'));
    }

    public function add(Request $request)
    {
        $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'qty' => 'nullable|integer|min:1|max:99',
        ], [
            'qty.max' => 'Jumlah maksimal per produk adalah 99.',
        ]);

        $productId = (int) $request->product_id;
        $product = Product::findOrFail($productId);

        if ((int) $product->stock <= 0) {
            return redirect()->back()->withErrors('Stok produk "' . $product->name . '" sedang habis.');
        }

        $qty = max(1, (int) ($request->qty ?? 1));
        $cart = $request->session()->get('cart', []);
        $newQty = ($cart[$productId] ?? 0) + $qty;

        if ($newQty > 99) {
            return redirect()->back()->withErrors('Jumlah maksimal per produk di keranjang adalah 99.');
        }

        if ($newQty > (int) $product->stock) {
            return redirect()->back()->withErrors('Jumlah melebihi stok tersedia (' . $product->stock . ').');
        }

        $cart[$productId] = $newQty;
        $request->session()->put('cart', $cart);

        return redirect()->back()->with('success', 'Product added to cart');
    }

    public function update(Request $request)
    {
        $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'qty' => 'required|integer|min:0|max:99',
        ], [
            'qty.max' => 'Jumlah maksimal per produk adalah 99.',
        ]);

        $productId = (int) $request->product_id;
        $qty = (int) $request->qty;

        $cart = $request->session()->get('cart', []);
        if ($qty <= 0) {
            unset($cart[$productId]);
        } else {
            $product = Product::findOrFail($productId);
            if ($qty > (int) $product->stock) {
                return redirect()->route('cart.index')->withErrors('Jumlah melebihi stok tersedia (' . $product->stock . ').');
            }
            $cart[$productId] = $qty;
        }
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('success', 'Cart updated');
    }

    public function remove(Request $request)
    {
        $request->validate(['product_id' => 'required|integer|exists:products,id']);
        $productId = (int) $request->product_id;
        $cart = $request->session()->get('cart', []);
        unset($cart[$productId]);
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('success', 'Item removed');
    }
}
