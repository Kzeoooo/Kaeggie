@php
    $isEdit = isset($sizePreset);
@endphp

<div class="space-y-6"
     x-data="{
        packL: @js(old('pack_length_cm', $sizePreset->pack_length_cm ?? '')),
        packW: @js(old('pack_width_cm', $sizePreset->pack_width_cm ?? '')),
        packH: @js(old('pack_height_cm', $sizePreset->pack_height_cm ?? '')),
        get volumetricKg() {
            const l = Number(this.packL);
            const w = Number(this.packW);
            const h = Number(this.packH);
            if (!(l > 0 && w > 0 && h > 0)) return null;
            return (l * w * h) / 6000;
        }
     }">

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        <div>
            <label for="code" class="block text-sm font-semibold text-brand-ink mb-1.5">Kode Ukuran *</label>
            <input type="text" id="code" name="code"
                   value="{{ old('code', $sizePreset->code ?? '') }}"
                   @if($isEdit) readonly disabled @else required @endif
                   placeholder="Contoh: S, M, L, XL, XXL"
                   class="w-full rounded-xl border-stone-300 {{ $isEdit ? 'bg-stone-100 text-stone-600 cursor-not-allowed' : 'bg-white text-stone-900' }} focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4 text-sm">
            @if($isEdit)
                <p class="text-xs text-brand-gray mt-1">Kode tidak dapat diubah setelah dibuat.</p>
            @endif
            @error('code')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="name" class="block text-sm font-semibold text-brand-ink mb-1.5">Nama Ukuran *</label>
            <input type="text" id="name" name="name" required
                   value="{{ old('name', $sizePreset->name ?? '') }}"
                   placeholder="Contoh: Medium (M)"
                   class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4 text-sm">
            @error('name')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="sort_order" class="block text-sm font-semibold text-brand-ink mb-1.5">Urutan Tampil</label>
            <input type="number" id="sort_order" name="sort_order" min="0" max="9999"
                   value="{{ old('sort_order', $sizePreset->sort_order ?? 0) }}"
                   class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4 text-sm tabular-nums">
            @error('sort_order')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 pt-4 border-t border-stone-200">
        <div>
            <label for="flat_width_cm" class="block text-sm font-semibold text-brand-ink mb-1.5">Lebar Datar (cm)</label>
            <input type="number" id="flat_width_cm" name="flat_width_cm" min="1" max="300"
                   value="{{ old('flat_width_cm', $sizePreset->flat_width_cm ?? '') }}"
                   placeholder="Opsional (1-300)"
                   class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4 text-sm tabular-nums">
            @error('flat_width_cm')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="flat_length_cm" class="block text-sm font-semibold text-brand-ink mb-1.5">Panjang Datar (cm)</label>
            <input type="number" id="flat_length_cm" name="flat_length_cm" min="1" max="300"
                   value="{{ old('flat_length_cm', $sizePreset->flat_length_cm ?? '') }}"
                   placeholder="Opsional (1-300)"
                   class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4 text-sm tabular-nums">
            @error('flat_length_cm')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="age_recommendation" class="block text-sm font-semibold text-brand-ink mb-1.5">Rekomendasi Usia</label>
            <input type="text" id="age_recommendation" name="age_recommendation"
                   value="{{ old('age_recommendation', $sizePreset->age_recommendation ?? '') }}"
                   placeholder="Contoh: 1 - 2 tahun"
                   class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4 text-sm">
            @error('age_recommendation')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="pt-4 border-t border-stone-200 space-y-4">
        <div>
            <h3 class="text-base font-bold text-brand-ink">Spesifikasi Paket Pengiriman</h3>
            <p class="text-xs text-brand-gray mt-0.5">
                Berat dan dimensi = paket jadi siap kirim, sudah divakum dan dikemas
            </p>
        </div>

        <div class="max-w-xs">
            <label for="pack_weight_g" class="block text-sm font-semibold text-brand-ink mb-1.5">Berat Paket (gram)</label>
            <input type="number" id="pack_weight_g" name="pack_weight_g" min="1" max="50000"
                   value="{{ old('pack_weight_g', $sizePreset->pack_weight_g ?? '') }}"
                   placeholder="1 - 50000"
                   class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4 text-sm tabular-nums">
            @error('pack_weight_g')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <details class="rounded-2xl border border-stone-300 bg-brand-surface p-4">
            <summary class="cursor-pointer text-sm font-semibold text-brand-ink select-none">
                Lanjutan (opsional) — Dimensi Paket (P &times; L &times; T)
            </summary>
            <p class="text-xs text-brand-gray mt-1 mb-4">
                Dipakai hanya jika perhitungan volumetrik diaktifkan.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <div>
                    <label for="pack_length_cm" class="block text-sm font-semibold text-brand-ink mb-1.5">Panjang Paket P (cm)</label>
                    <input type="number" id="pack_length_cm" name="pack_length_cm" min="1" max="300"
                           x-model="packL"
                           placeholder="1 - 300"
                           class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4 text-sm tabular-nums">
                    @error('pack_length_cm')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="pack_width_cm" class="block text-sm font-semibold text-brand-ink mb-1.5">Lebar Paket L (cm)</label>
                    <input type="number" id="pack_width_cm" name="pack_width_cm" min="1" max="300"
                           x-model="packW"
                           placeholder="1 - 300"
                           class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4 text-sm tabular-nums">
                    @error('pack_width_cm')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="pack_height_cm" class="block text-sm font-semibold text-brand-ink mb-1.5">Tinggi Paket T (cm)</label>
                    <input type="number" id="pack_height_cm" name="pack_height_cm" min="1" max="300"
                           x-model="packH"
                           placeholder="1 - 300"
                           class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-2.5 px-4 text-sm tabular-nums">
                    @error('pack_height_cm')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="mt-4 p-4 rounded-2xl bg-white border border-brand-gray-light/40 text-sm text-brand-ink space-y-1">
                <div>
                    <span class="font-semibold">Estimasi berat volumetrik (P &times; L &times; T / 6000):</span>
                    <template x-if="volumetricKg !== null">
                        <span class="ml-1 font-bold text-brand-pink-600 tabular-nums"
                              x-text="`${volumetricKg.toFixed(2)} kg (${Math.round(volumetricKg * 1000)} g)`"></span>
                    </template>
                    <template x-if="volumetricKg === null">
                        <span class="ml-1 text-brand-gray">Belum dihitung (isi P, L, T untuk melihat estimasi).</span>
                    </template>
                </div>
            </div>
        </details>
    </div>

    <div class="pt-4 border-t border-stone-200 flex flex-col sm:flex-row gap-6">
        <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-brand-ink cursor-pointer">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1"
                   @checked(old('is_active', $sizePreset->is_active ?? true))
                   class="rounded border-stone-300 text-brand-pink-600 focus:ring-2 focus:ring-brand-pink/20">
            Aktif
        </label>

        <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-brand-ink cursor-pointer">
            <input type="hidden" name="is_final" value="0">
            <input type="checkbox" name="is_final" value="1"
                   @checked(old('is_final', isset($sizePreset) ? ! $sizePreset->is_provisional : false))
                   class="rounded border-stone-300 text-brand-pink-600 focus:ring-2 focus:ring-brand-pink/20">
            Data sudah final (hilangkan status Sementara)
        </label>
    </div>
</div>
