<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShippingSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShippingSettingController extends Controller
{
    public function edit(): View
    {
        $setting = ShippingSetting::current();

        return view('admin.shipping.settings', compact('setting'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'use_volumetric' => ['nullable', 'boolean'],
            'volumetric_divisor' => ['required', 'integer', 'min:100', 'max:50000'],
            'rounding_tolerance_g' => ['required', 'integer', 'min:0', 'max:999'],
            'min_chargeable_kg' => ['required', 'integer', 'min:1', 'max:100'],
            'max_chargeable_kg' => ['required', 'integer', 'min:1', 'max:1000', 'gte:min_chargeable_kg'],
            'handling_fee' => ['required', 'integer', 'min:0', 'max:1000000'],
            'free_shipping_min' => ['nullable', 'integer', 'min:1', 'max:100000000'],
        ]);

        $setting = ShippingSetting::current();
        $setting->update([
            'use_volumetric' => $request->boolean('use_volumetric'),
            'volumetric_divisor' => (int) $validated['volumetric_divisor'],
            'rounding_tolerance_g' => (int) $validated['rounding_tolerance_g'],
            'min_chargeable_kg' => (int) $validated['min_chargeable_kg'],
            'max_chargeable_kg' => (int) $validated['max_chargeable_kg'],
            'handling_fee' => (int) $validated['handling_fee'],
            'free_shipping_min' => array_key_exists('free_shipping_min', $validated) && $validated['free_shipping_min'] !== null
                ? (int) $validated['free_shipping_min']
                : null,
        ]);

        return redirect()
            ->route('admin.shipping.settings.edit')
            ->with('success', 'Pengaturan ongkir berhasil disimpan.');
    }
}
