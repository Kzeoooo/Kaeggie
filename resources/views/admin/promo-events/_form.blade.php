@php
    $existingPrices = $promoEvent->exists
        ? $promoEvent->prices->pluck('bundle_price', 'size_preset_id')->all()
        : [];
@endphp

<div x-data="{ type: @js(old('type', $promoEvent->type ?? 'pay1get3')) }" class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div class="sm:col-span-2">
            <label class="block text-sm font-semibold text-brand-ink mb-1.5">Nama Event *</label>
            <input type="text" name="name" value="{{ old('name', $promoEvent->name) }}" required
                   placeholder="Contoh: Event Pay 1 Get 3 Akhir Tahun"
                   class="w-full rounded-xl border-stone-300 bg-white text-stone-900 placeholder:text-stone-400 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4">
            @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-sm font-semibold text-brand-ink mb-1.5">Jenis Promo *</label>
            <select name="type" x-model="type"
                    class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4">
                @foreach(\App\Models\PromoEvent::TYPES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            @error('type')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-sm font-semibold text-brand-ink mb-1.5">Urutan Tampil</label>
            <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $promoEvent->sort_order ?? 0) }}"
                   class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4 tabular-nums">
            @error('sort_order')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="sm:col-span-2">
            <label class="block text-sm font-semibold text-brand-ink mb-1.5">Deskripsi Singkat (Opsional)</label>
            <textarea name="description" rows="3"
                      placeholder="Jelaskan syarat singkat promo yang tampil kepada pelanggan..."
                      class="w-full rounded-xl border-stone-300 bg-white text-stone-900 placeholder:text-stone-400 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4">{{ old('description', $promoEvent->description) }}</textarea>
            @error('description')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
    </div>

    {{-- Pengaturan PAY 1 GET 3 --}}
    <div x-show="type === 'pay1get3'" x-cloak class="rounded-2xl border border-brand-gray-light/40 bg-brand-surface p-5 space-y-4">
        <div>
            <h2 class="text-base font-bold text-brand-ink">Harga Paket Pay 1 Get 3 per Ukuran</h2>
            <p class="text-xs text-brand-gray mt-1">
                Masukkan harga paket untuk <strong>3 pcs</strong> pada ukuran yang sama. Jika pelanggan memilih <strong>mix size</strong>, sistem otomatis menghitung harga satuan promo (harga paket ÷ 3) lalu menjumlahkannya.
            </p>
        </div>

        @error('prices')<p class="text-red-600 text-xs font-semibold">{{ $message }}</p>@enderror

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($sizePresets as $preset)
                <div class="bg-white rounded-xl border border-stone-200 p-4 space-y-2"
                     x-data="{ val: @js((string) old('prices.' . $preset->id, $existingPrices[$preset->id] ?? '')) }">
                    <label class="block text-sm font-bold text-brand-ink">
                        Ukuran {{ $preset->code }}
                        @if($preset->name && $preset->name !== $preset->code)
                            <span class="font-normal text-brand-gray">({{ $preset->name }})</span>
                        @endif
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-brand-gray">Rp</span>
                        <input type="number" min="0" step="1"
                               name="prices[{{ $preset->id }}]"
                               x-model="val"
                               placeholder="Kosongkan jika tidak ikut"
                               class="w-full pl-9 pr-3 py-2 rounded-xl border-stone-300 text-sm text-stone-900 tabular-nums focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20">
                    </div>
                    <p class="text-[11px] font-semibold text-brand-pink-600 tabular-nums"
                       x-show="Number(val) > 0"
                       x-text="'Terbaca: Rp ' + Number(val).toLocaleString('id-ID') + ' (≈ Rp ' + Math.round(Number(val) / 3).toLocaleString('id-ID') + '/pcs)'"></p>
                    <p class="text-[11px] text-brand-gray" x-show="!(Number(val) > 0)">Harga untuk 3 pcs (mix motif bebas).</p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Pengaturan TRADE-IN & PROMO SATUAN --}}
    <div x-show="type === 'trade_in' || type === 'unit_promo'" x-cloak class="rounded-2xl border border-brand-gray-light/40 bg-brand-surface p-5 space-y-4">
        <div>
            <h2 class="text-base font-bold text-brand-ink" x-text="type === 'trade_in' ? 'Pengaturan Diskon Trade-In' : 'Pengaturan Diskon Promo Satuan'"></h2>
            <p class="text-xs text-brand-gray mt-1" x-show="type === 'trade_in'">
                Saat pelanggan memilih promo Trade-In di checkout, mereka <strong>wajib mengunggah foto bantal lama</strong>. Admin dapat memverifikasi foto tersebut di halaman detail order.
            </p>
            <p class="text-xs text-brand-gray mt-1" x-show="type === 'unit_promo'">
                Diskon akan tampil sebagai badge <strong>Promo</strong> di dashboard utama, katalog, dan otomatis memotong total saat checkout.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-brand-ink mb-1.5">Bentuk Diskon *</label>
                <select name="discount_type"
                        class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4">
                    <option value="fixed" {{ old('discount_type', $promoEvent->discount_type) === 'fixed' ? 'selected' : '' }}>Nominal Rupiah (Rp)</option>
                    <option value="percent" {{ old('discount_type', $promoEvent->discount_type) === 'percent' ? 'selected' : '' }}>Persentase (%)</option>
                </select>
                @error('discount_type')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-brand-ink mb-1.5">Nilai Diskon *</label>
                <input type="number" min="1" step="1" name="discount_value"
                       value="{{ old('discount_value', $promoEvent->discount_value) }}"
                       placeholder="Contoh: 50000 atau 15"
                       class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4 tabular-nums">
                @error('discount_value')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    {{-- Jadwal & Status Aktif --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-2">
        <div>
            <label class="block text-sm font-semibold text-brand-ink mb-1.5">Mulai (Opsional)</label>
            <input type="datetime-local" name="starts_at"
                   value="{{ old('starts_at', $promoEvent->starts_at?->format('Y-m-d\TH:i')) }}"
                   class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4">
            @error('starts_at')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-sm font-semibold text-brand-ink mb-1.5">Selesai (Opsional)</label>
            <input type="datetime-local" name="ends_at"
                   value="{{ old('ends_at', $promoEvent->ends_at?->format('Y-m-d\TH:i')) }}"
                   class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4">
            @error('ends_at')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
    </div>

    <label class="inline-flex items-center gap-3 p-4 rounded-2xl border border-stone-200 bg-stone-50 cursor-pointer w-full">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1"
               {{ old('is_active', $promoEvent->is_active) ? 'checked' : '' }}
               class="rounded border-stone-300 text-brand-pink-600 focus:ring-brand-pink/20 h-5 w-5">
        <span>
            <span class="block text-sm font-bold text-brand-ink">Aktifkan Event Sekarang</span>
            <span class="block text-xs text-brand-gray">Saat aktif (dan sesuai jadwal), event otomatis tampil di Dashboard utama pelanggan, katalog, dan checkout.</span>
        </span>
    </label>
</div>
