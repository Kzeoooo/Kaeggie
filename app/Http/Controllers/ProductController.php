<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Rating;
use App\Services\CurrencyService;
use App\Services\PromoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{
    /**
     * Tampilan utama produk dengan fitur pencarian, filter, dan konversi kurs.
     */
    public function index(Request $request, CurrencyService $currencyService)
    {
        $currency = $currencyService->getCurrentCurrency();

        $query = Product::with(['category', 'variants'])->latest();

        if ($request->filled('q')) {
            $query->where('name', 'like', '%' . $request->q . '%');
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->paginate(12)->appends($request->only('q', 'category_id'));
        $categories = Category::all();

        $result = $currencyService->getRate($currency);

        $rate = $result['rate'];
        $apiStatus = $result['success'] ? 'success' : 'failed';
        $errorMessage = $result['message'];

        $activeEvents = app(PromoService::class)->activeEvents();
        $activeUnitPromo = $activeEvents->firstWhere('type', \App\Models\PromoEvent::TYPE_UNIT_PROMO);

        foreach ($products as $product) {
            $product->converted_price = $product->price_from * $rate;
            $product->converted_price_to = $product->price_to * $rate;
        }

        return view('products.index', compact(
            'products',
            'categories',
            'currency',
            'rate',
            'apiStatus',
            'errorMessage',
            'activeEvents',
            'activeUnitPromo'
        ));
    }

    /**
     * Menampilkan detail produk dan produk terkait.
     */
    public function show(Product $product, CurrencyService $currencyService)
    {
        $currency = $currencyService->getCurrentCurrency();

        $product->load([
            'category',
            'activeVariants.sizePreset',
            'variants.sizePreset',
            'ratings' => fn ($q) => $q->with('user')->latest(),
        ]);

        $result = $currencyService->getRate($currency);
        $rate = $result['rate'];

        $product->converted_price = $product->price_from * $rate;

        $activeVariants = $product->activeVariants;
        $variantsPayload = $activeVariants->map(function ($variant) use ($rate) {
            return [
                'id' => $variant->id,
                'name' => $variant->name,
                'price' => (int) $variant->price,
                'converted_price' => round($variant->price * $rate, 2),
                'stock' => (int) $variant->stock,
                'age_recommendation' => $variant->effective_age_recommendation,
                'flat_width_cm' => $variant->effective_flat_width_cm,
                'flat_length_cm' => $variant->effective_flat_length_cm,
                'image_url' => $variant->image_url,
            ];
        })->values();

        $relatedProducts = Product::with('variants')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->latest()
            ->limit(4)
            ->get();

        foreach ($relatedProducts as $relatedProduct) {
            $relatedProduct->converted_price = $relatedProduct->price_from * $rate;
        }

        $user = Auth::user();
        $hasReviewed = false;
        $canReview = false;

        if ($user) {
            $hasReviewed = Rating::where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->exists();

            if (! $hasReviewed) {
                $canReview = Order::where('user_id', $user->id)
                    ->where('status', 'delivered')
                    ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
                    ->exists();
            }
        }

        return view('products.show', compact(
            'product',
            'activeVariants',
            'variantsPayload',
            'relatedProducts',
            'currency',
            'rate',
            'canReview',
            'hasReviewed'
        ));
    }
}
