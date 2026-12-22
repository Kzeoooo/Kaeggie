<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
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
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
            'category_id' => ['nullable', 'exists:categories,id'],

            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.name' => ['required', 'string', 'max:100'],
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
            'variants.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'variants.*.remove_image' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $variants = $this->input('variants', []);
                if (! is_array($variants)) {
                    return;
                }

                $seenNames = [];
                foreach ($variants as $index => $variant) {
                    $rawName = trim((string) ($variant['name'] ?? ''));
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
                        $weight = $variant['pack_weight_g'] ?? null;
                        if ($weight === null || $weight === '' || (int) $weight < 1) {
                            $validator->errors()->add(
                                "variants.{$index}.pack_weight_g",
                                'Varian aktif wajib memiliki berat paket vakum (gram).'
                            );
                        }
                    }
                }
            },
        ];
    }
}
