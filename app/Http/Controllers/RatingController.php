<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Rating;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    public function store(Request $request, Product $product)
    {
        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $user = $request->user();

        $exists = Rating::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->exists();

        if ($exists) {
            return back()->withErrors('Anda sudah memberikan rating untuk produk ini.');
        }

        Rating::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'rating' => (int) $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);

        return back()->with('status', 'Terima kasih! Rating Anda telah disimpan.');
    }
}
