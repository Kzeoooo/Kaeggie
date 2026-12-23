<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Models\ShippingSetting;
use App\Services\ShippingService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShippingTestController extends Controller
{
    public function index(Request $request, ShippingService $shippingService): View
    {
        $provinces = config('shipping.provinces', []);
        $variants = ProductVariant::with(['product', 'sizePreset'])
            ->where('is_active', true)
            ->orderBy('product_id')
            ->orderBy('sort_order')
            ->get();

        $setting = ShippingSetting::current();
        $result = null;
        $error = null;

        $selectedProvince = $request->input('province', '');
        $selectedCity = $request->input('city', '');
        $submittedItems = $request->input('items', []);

        if ($request->isMethod('post')) {
            $validated = $request->validate([
                'province' => ['required', 'string', Rule::in($provinces)],
                'city' => ['required', 'string', 'max:100'],
                'items' => ['required', 'array', 'min:1'],
                'items.*.variant_id' => ['required', 'integer', 'exists:product_variants,id'],
                'items.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
            ]);

            $calcItems = [];
            $subtotal = 0;
            $variantMap = $variants->keyBy('id');

            foreach ($validated['items'] as $row) {
                $variant = $variantMap->get((int) $row['variant_id'])
                    ?? ProductVariant::with(['product', 'sizePreset'])->findOrFail((int) $row['variant_id']);
                $qty = (int) $row['qty'];
                $calcItems[] = ['variant' => $variant, 'qty' => $qty];
                $subtotal += (int) $variant->price * $qty;
            }

            try {
                $result = $shippingService->calculate(
                    $calcItems,
                    $validated['province'],
                    $validated['city'],
                    $subtotal
                );
                $result['subtotal'] = $subtotal;
            } catch (DomainException $e) {
                $error = $e->getMessage();
            }
        }

        return view('admin.shipping.test', compact(
            'provinces',
            'variants',
            'setting',
            'result',
            'error',
            'selectedProvince',
            'selectedCity',
            'submittedItems'
        ));
    }
}
