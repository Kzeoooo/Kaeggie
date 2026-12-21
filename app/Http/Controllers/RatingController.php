<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Rating;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    public function store(Request $request, Product $product)
    {
        $data = $request->validate([
            'order_id' => 'nullable|integer|exists:orders,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $user = $request->user();

        if (! empty($data['order_id'])) {
            $deliveredOrder = Order::where('id', $data['order_id'])
                ->where('user_id', $user->id)
                ->where('status', 'delivered')
                ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
                ->first();
        } else {
            $deliveredOrder = Order::where('user_id', $user->id)
                ->where('status', 'delivered')
                ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
                ->latest('id')
                ->first();
        }

        if (! $deliveredOrder) {
            return back()->withErrors(
                'Rating hanya dapat diberikan setelah pesanan berisi produk ini berstatus sampai/selesai.'
            );
        }

        $exists = Rating::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->exists();

        if ($exists) {
            return back()->withErrors('Anda sudah memberikan rating untuk produk ini.');
        }

        try {
            Rating::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'order_id' => $deliveredOrder->id,
                'rating' => (int) $data['rating'],
                'comment' => $data['comment'] ?? null,
            ]);
        } catch (UniqueConstraintViolationException $e) {
            return back()->withErrors('Anda sudah memberikan rating untuk produk ini.');
        }

        return back()->with('status', 'Terima kasih! Rating Anda telah disimpan.');
    }
}
