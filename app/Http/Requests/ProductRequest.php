<?php

namespace App\Http\Requests;

use App\Models\SizePreset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'category_id' => ['nullable', 'exists:categories,id'],

            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.size_preset_id' => ['nullable', 'integer', 'exists:size_presets,id'],
            'variants.*.custom_specs' => ['nullable', 'boolean'],
            'variants.*.name' => ['required_without:variants.*.size_preset_id', 'nullable', 'string', 'max:100'],
            'variants.*.sku' => ['nullable', 'string', 'max:100'],
            'variants.*.price' => ['required', 'integer', 'min:0'],
            'variants.*.stock' => ['required', 'integer', 'min:0'],
            'variants.*.pack_weight_g' => ['nullable', 'integer', 'min:1'],
            'variants.*.pack_length_cm' => ['nullable', 'integer', 'min:1'],
            'variants.*.pack_width_cm' => ['nullable', 'integer', 'min:1'],
            'variants.*.pack_height_cm' => ['nullable', 'integer', 'min:1'],
            'variants.*.flat_width_cm' => ['nullable', 'integer', 'min:1'],
            'variants.*.flat_length_cm' => ['nullable', 'integer', 'min:1'],
            'variants.*.age_recommendation' => ['nullable', 'string', 'max:100'],
            'variants.*.sort_order' => ['nullable', 'integer'],
            'variants.*.is_active' => ['nullable', 'boolean'],
            'variants.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'variants.*.remove_image' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.max' => 'Ukuran foto maksimal 5 MB.',
            'image.image' => 'Format harus JPG, PNG, atau WebP.',
            'image.mimes' => 'Format harus JPG, PNG, atau WebP.',
            'variants.*.image.max' => 'Ukuran foto maksimal 5 MB.',
            'variants.*.image.image' => 'Format harus JPG, PNG, atau WebP.',
            'variants.*.image.mimes' => 'Format harus JPG, PNG, atau WebP.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $mainFile = $this->file('image');
                if ($mainFile && ! $mainFile->isValid()) {
                    Log::warning('Product main image upload failed', [
                        'error_code' => $mainFile->getError(),
                        'error_message' => $mainFile->getErrorMessage(),
                    ]);
                }

                $variants = $this->input('variants', []);
                if (! is_array($variants)) {
                    return;
                }

                $presetIds = collect($variants)
                    ->pluck('size_preset_id')
                    ->filter(fn ($id) => $id !== null && $id !== '')
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->values()
                    ->all();
                $presetsById = ! empty($presetIds)
                    ? SizePreset::whereIn('id', $presetIds)->get()->keyBy('id')
                    : collect();

                $seenNames = [];
                $seenPresetIds = [];
                foreach ($variants as $index => $variant) {
                    $variantFile = $this->file("variants.{$index}.image");
                    if ($variantFile && ! $variantFile->isValid()) {
                        Log::warning('Product variant image upload failed', [
                            'variant_index' => $index,
                            'error_code' => $variantFile->getError(),
                            'error_message' => $variantFile->getErrorMessage(),
                        ]);
                    }

                    $presetId = ! empty($variant['size_preset_id']) ? (int) $variant['size_preset_id'] : null;
                    $preset = $presetId ? $presetsById->get($presetId) : null;

                    if ($presetId !== null) {
                        if (isset($seenPresetIds[$presetId])) {
                            $validator->errors()->add(
                                "variants.{$index}.size_preset_id",
                                'Ukuran preset tidak boleh duplikat dalam satu produk.'
                            );
                        }
                        $seenPresetIds[$presetId] = true;
                    }

                    $rawName = $preset
                        ? trim((string) $preset->code)
                        : trim((string) ($variant['name'] ?? ''));
                    $normalized = mb_strtolower($rawName);
                    if ($normalized !== '') {
                        if (isset($seenNames[$normalized])) {
                            $validator->errors()->add(
                                "variants.{$index}.name",
                                'Nama varian tidak boleh duplikat dalam satu produk.'
                            );
                        }
                        $seenNames[$normalized] = true;
                    }

                    $isActive = filter_var($variant['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    if ($isActive) {
                        if ($preset) {
                            $effectiveWeight = $preset->pack_weight_g;
                            if ($effectiveWeight === null || (int) $effectiveWeight < 1) {
                                $validator->errors()->add(
                                    "variants.{$index}.size_preset_id",
                                    'Preset ukuran yang dipilih belum memiliki berat paket (gram).'
                                );
                            }
                        } else {
                            $weight = $variant['pack_weight_g'] ?? null;
                            if ($weight === null || $weight === '' || (int) $weight < 1) {
                                $validator->errors()->add(
                                    "variants.{$index}.pack_weight_g",
                                    'Varian aktif wajib memiliki berat paket vakum (gram).'
                                );
                            }
                        }
                    }
                }
            },
        ];
    }
}
