<?php

use App\Http\Controllers\PaymentWebhookController;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

$transformPublicProduct = static function (Product $product): array {
    return [
        'id' => $product->id,
        'name' => $product->name,
        'slug' => $product->slug,
        'description' => $product->description,
        'image_url' => $product->image_url,
        'price_from' => $product->price_from,
        'price_to' => $product->price_to,
        'total_stock' => $product->total_stock,
        'category' => $product->category ? [
            'id' => $product->category->id,
            'name' => $product->category->name,
            'slug' => $product->category->slug,
        ] : null,
        'variants' => $product->activeVariants->map(fn ($variant) => [
            'id' => $variant->id,
            'name' => $variant->name,
            'price' => (int) $variant->price,
            'stock' => (int) $variant->stock,
            'age_recommendation' => $variant->effective_age_recommendation,
            'flat_width_cm' => $variant->effective_flat_width_cm,
            'flat_length_cm' => $variant->effective_flat_length_cm,
            'image_url' => $variant->image_url,
        ])->values(),
    ];
};

Route::get('/products', function (Request $request) use ($transformPublicProduct) {
    $query = Product::with(['category', 'activeVariants.product', 'activeVariants.sizePreset'])->latest();

    if ($request->filled('q')) {
        $q = $request->q;
        $query->where('name', 'like', "%{$q}%");
    }

    if ($request->filled('category_id')) {
        $query->where('category_id', $request->category_id);
    }

    $paginator = $query->paginate(15);
    $paginator->setCollection(
        $paginator->getCollection()->map($transformPublicProduct)
    );

    return $paginator;
});

Route::get('/products/{product}', function (Product $product) use ($transformPublicProduct) {
    $product->load(['category', 'activeVariants.product', 'activeVariants.sizePreset']);

    return $transformPublicProduct($product);
});

Route::get('/categories', function () {
    return Category::orderBy('name')->get(['id', 'name', 'slug']);
});

Route::post('/payments/midtrans/webhook', [PaymentWebhookController::class, 'handle'])
    ->middleware('throttle:midtrans-webhook')
    ->name('payments.midtrans.webhook');
