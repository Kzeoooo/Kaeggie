<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SizePresetRequest;
use App\Models\SizePreset;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SizePresetController extends Controller
{
    public function index(): View
    {
        $presets = SizePreset::withCount('variants')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.size-presets.index', compact('presets'));
    }

    public function create(): View
    {
        return view('admin.size-presets.create');
    }

    public function store(SizePresetRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        SizePreset::create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'flat_width_cm' => $validated['flat_width_cm'] ?? null,
            'flat_length_cm' => $validated['flat_length_cm'] ?? null,
            'age_recommendation' => $validated['age_recommendation'] ?? null,
            'pack_weight_g' => $validated['pack_weight_g'] ?? null,
            'pack_length_cm' => $validated['pack_length_cm'] ?? null,
            'pack_width_cm' => $validated['pack_width_cm'] ?? null,
            'pack_height_cm' => $validated['pack_height_cm'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
            'is_provisional' => ! $request->boolean('is_final', false),
        ]);

        return redirect()
            ->route('admin.size-presets.index')
            ->with('success', 'Preset ukuran berhasil ditambahkan.');
    }

    public function edit(SizePreset $sizePreset): View
    {
        return view('admin.size-presets.edit', compact('sizePreset'));
    }

    public function update(SizePresetRequest $request, SizePreset $sizePreset): RedirectResponse
    {
        $validated = $request->validated();

        $sizePreset->update([
            'name' => trim($validated['name']),
            'flat_width_cm' => $validated['flat_width_cm'] ?? null,
            'flat_length_cm' => $validated['flat_length_cm'] ?? null,
            'age_recommendation' => $validated['age_recommendation'] ?? null,
            'pack_weight_g' => $validated['pack_weight_g'] ?? null,
            'pack_length_cm' => $validated['pack_length_cm'] ?? null,
            'pack_width_cm' => $validated['pack_width_cm'] ?? null,
            'pack_height_cm' => $validated['pack_height_cm'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
            'is_provisional' => ! $request->boolean('is_final'),
        ]);

        return redirect()
            ->route('admin.size-presets.index')
            ->with('success', 'Preset ukuran berhasil diperbarui.');
    }

    public function destroy(SizePreset $sizePreset): RedirectResponse
    {
        if ($sizePreset->variants()->exists()) {
            return redirect()
                ->route('admin.size-presets.index')
                ->withErrors('Preset ukuran yang masih dipakai varian tidak dapat dihapus. Nonaktifkan saja.');
        }

        $sizePreset->delete();

        return redirect()
            ->route('admin.size-presets.index')
            ->with('success', 'Preset ukuran berhasil dihapus.');
    }
}
