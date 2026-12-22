<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SizePresetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->route('size_preset') !== null;

        $rules = [
            'name' => 'required|string|max:100',
            'flat_width_cm' => 'nullable|integer|min:1|max:300',
            'flat_length_cm' => 'nullable|integer|min:1|max:300',
            'age_recommendation' => 'nullable|string|max:255',
            'pack_weight_g' => 'nullable|integer|min:1|max:50000',
            'pack_length_cm' => 'nullable|integer|min:1|max:300',
            'pack_width_cm' => 'nullable|integer|min:1|max:300',
            'pack_height_cm' => 'nullable|integer|min:1|max:300',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
            'is_final' => 'nullable|boolean',
        ];

        if (! $isUpdate) {
            $rules['code'] = [
                'required',
                'string',
                'max:50',
                Rule::unique('size_presets', 'code'),
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode ukuran wajib diisi.',
            'code.unique' => 'Kode ukuran sudah digunakan.',
            'name.required' => 'Nama ukuran wajib diisi.',
            'pack_weight_g.min' => 'Berat paket minimal 1 gram.',
            'pack_weight_g.max' => 'Berat paket maksimal 50.000 gram.',
            'flat_width_cm.min' => 'Lebar datar minimal 1 cm.',
            'flat_width_cm.max' => 'Lebar datar maksimal 300 cm.',
            'flat_length_cm.min' => 'Panjang datar minimal 1 cm.',
            'flat_length_cm.max' => 'Panjang datar maksimal 300 cm.',
            'pack_length_cm.min' => 'Panjang paket minimal 1 cm.',
            'pack_length_cm.max' => 'Panjang paket maksimal 300 cm.',
            'pack_width_cm.min' => 'Lebar paket minimal 1 cm.',
            'pack_width_cm.max' => 'Lebar paket maksimal 300 cm.',
            'pack_height_cm.min' => 'Tinggi paket minimal 1 cm.',
            'pack_height_cm.max' => 'Tinggi paket maksimal 300 cm.',
        ];
    }
}
