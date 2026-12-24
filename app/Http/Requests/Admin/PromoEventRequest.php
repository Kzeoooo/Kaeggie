<?php

namespace App\Http\Requests\Admin;

use App\Models\PromoEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PromoEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $type = $this->input('type');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(array_keys(PromoEvent::TYPES))],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'discount_type' => ['nullable', 'string', Rule::in(['fixed', 'percent'])],
            'discount_value' => ['nullable', 'integer', 'min:1'],
            'prices' => ['nullable', 'array'],
            'prices.*' => ['nullable', 'integer', 'min:0'],
        ];

        if (in_array($type, [PromoEvent::TYPE_TRADE_IN, PromoEvent::TYPE_UNIT_PROMO], true)) {
            $rules['discount_type'] = ['required', 'string', Rule::in(['fixed', 'percent'])];
            $rules['discount_value'] = $this->input('discount_type') === 'percent'
                ? ['required', 'integer', 'min:1', 'max:100']
                : ['required', 'integer', 'min:1', 'max:100000000'];
        }

        if ($type === PromoEvent::TYPE_PAY1GET3) {
            $rules['prices'] = ['required', 'array'];
        }

        return $rules;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->input('type') === PromoEvent::TYPE_PAY1GET3) {
                $prices = $this->input('prices', []);
                $hasPositive = false;
                foreach ($prices as $value) {
                    if ($value !== null && $value !== '' && (int) $value > 0) {
                        $hasPositive = true;
                        break;
                    }
                }
                if (! $hasPositive) {
                    $validator->errors()->add('prices', 'Isi minimal satu harga paket 3 pcs untuk ukuran yang ikut event Pay 1 Get 3.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama event wajib diisi.',
            'type.required' => 'Jenis promo wajib dipilih.',
            'discount_type.required' => 'Pilih jenis diskon (Nominal Rp atau Persen %).',
            'discount_value.required' => 'Nilai diskon wajib diisi.',
            'discount_value.max' => 'Nilai diskon persen maksimal 100%.',
            'ends_at.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ];
    }
}
