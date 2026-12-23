@php
    $sizePresetsCollection = ($sizePresets ?? collect())->values();
    $presetsForJs = $sizePresetsCollection->map(fn ($p) => [
        'id' => (string) $p->id,
        'code' => $p->code,
        'name' => $p->name,
        'pack_weight_g' => $p->pack_weight_g,
        'pack_length_cm' => $p->pack_length_cm,
        'pack_width_cm' => $p->pack_width_cm,
        'pack_height_cm' => $p->pack_height_cm,
        'flat_width_cm' => $p->flat_width_cm,
        'flat_length_cm' => $p->flat_length_cm,
        'age_recommendation' => $p->age_recommendation,
        'is_provisional' => (bool) $p->is_provisional,
        'has_missing_weight' => $p->pack_weight_g === null || (int) $p->pack_weight_g <= 0,
    ])->values()->all();

    $defaultPresetId = ! empty($presetsForJs) ? $presetsForJs[0]['id'] : '__manual__';

    $initialVariants = old('variants');
    if (! is_array($initialVariants)) {
        if (isset($product) && $product->relationLoaded('variants') ? $product->variants->isNotEmpty() : (isset($product) && $product->variants()->exists())) {
            $initialVariants = $product->variants->map(function ($v) {
                $isManual = $v->custom_specs || ! $v->size_preset_id;

                return [
                    'id' => $v->id,
                    'size_preset_id' => $isManual ? '__manual__' : (string) $v->size_preset_id,
                    'name' => $v->name,
                    'price' => $v->price,
                    'stock' => $v->stock,
                    'pack_weight_g' => $v->pack_weight_g,
                    'pack_length_cm' => $v->pack_length_cm,
                    'pack_width_cm' => $v->pack_width_cm,
                    'pack_height_cm' => $v->pack_height_cm,
                    'flat_width_cm' => $v->flat_width_cm,
                    'flat_length_cm' => $v->flat_length_cm,
                    'age_recommendation' => $v->age_recommendation,
                    'sort_order' => $v->sort_order,
                    'is_active' => $v->is_active,
                    'existing_image_url' => ($v->image_path && Storage::disk('public')->exists($v->image_path)) ? Storage::disk('public')->url($v->image_path) : null,
                    'remove_image' => false,
                ];
            })->values()->all();
        } else {
            $initialVariants = [[
                'id' => null,
                'size_preset_id' => $defaultPresetId,
                'name' => ! empty($presetsForJs) ? $presetsForJs[0]['code'] : '',
                'price' => '',
                'stock' => 0,
                'pack_weight_g' => '',
                'pack_length_cm' => '',
                'pack_width_cm' => '',
                'pack_height_cm' => '',
                'flat_width_cm' => '',
                'flat_length_cm' => '',
                'age_recommendation' => '',
                'sort_order' => 0,
                'is_active' => true,
                'existing_image_url' => null,
                'remove_image' => false,
            ]];
        }
    } else {
        $existingById = isset($product) ? $product->variants->keyBy('id') : collect();
        $initialVariants = collect($initialVariants)->map(function ($row, $idx) use ($existingById) {
            $existing = ! empty($row['id']) ? $existingById->get((int) $row['id']) : null;
            $rawPresetId = $row['size_preset_id'] ?? null;
            $isManual = empty($rawPresetId) || $rawPresetId === '__manual__';

            return [
                'id' => $row['id'] ?? null,
                'size_preset_id' => $isManual ? '__manual__' : (string) $rawPresetId,
                'name' => $row['name'] ?? '',
                'price' => $row['price'] ?? '',
                'stock' => $row['stock'] ?? 0,
                'pack_weight_g' => $row['pack_weight_g'] ?? '',
                'pack_length_cm' => $row['pack_length_cm'] ?? '',
                'pack_width_cm' => $row['pack_width_cm'] ?? '',
                'pack_height_cm' => $row['pack_height_cm'] ?? '',
                'flat_width_cm' => $row['flat_width_cm'] ?? '',
                'flat_length_cm' => $row['flat_length_cm'] ?? '',
                'age_recommendation' => $row['age_recommendation'] ?? '',
                'sort_order' => $row['sort_order'] ?? $idx,
                'is_active' => filter_var($row['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'existing_image_url' => ($existing && $existing->image_path && Storage::disk('public')->exists($existing->image_path)) ? Storage::disk('public')->url($existing->image_path) : null,
                'remove_image' => filter_var($row['remove_image'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        })->values()->all();
    }
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <div class="lg:col-span-2 space-y-6">
        <div>
            <label class="block text-sm font-semibold text-brand-ink mb-2">Nama Produk</label>
            <input type="text" name="name"
                   value="{{ old('name', $product->name ?? '') }}"
                   class="w-full rounded-xl border-stone-300 bg-white text-stone-900 placeholder:text-stone-400 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-3 px-4 transition-colors"
                   placeholder="Contoh: Hugging Pillow">
            @error('name')<p class="text-red-500 text-sm mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-sm font-semibold text-brand-ink mb-2">Deskripsi</label>
            <textarea name="description" rows="5"
                      class="w-full rounded-xl border-stone-300 bg-white text-stone-900 placeholder:text-stone-400 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-3 px-4 transition-colors resize-none"
                      placeholder="Jelaskan detail produk...">{{ old('description', $product->description ?? '') }}</textarea>
            @error('description')<p class="text-red-500 text-sm mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-sm font-semibold text-brand-ink mb-2">Kategori</label>
            <select name="category_id"
                    class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 py-3 px-4 transition-colors cursor-pointer">
                <option value="">-- Pilih Kategori --</option>
                @foreach($categories ?? [] as $cat)
                    <option value="{{ $cat->id }}" {{ (string)($cat->id) === (string) old('category_id', $product->category_id ?? '') ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>
            @error('category_id')<p class="text-red-500 text-sm mt-1">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="lg:col-span-1 space-y-3" x-data="{ previewUrl: @js(!empty($product->image) && Storage::disk('public')->exists($product->image) ? Storage::disk('public')->url($product->image) : null), removeProductImage: false }">
        <label class="block text-sm font-semibold text-brand-ink">Foto Utama Produk</label>

        <div class="relative w-full h-72 bg-stone-50 border-2 border-dashed border-stone-300 rounded-2xl flex flex-col items-center justify-center overflow-hidden hover:bg-brand-surface transition-colors group">
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp"
                   @change="const f = $event.target.files[0]; if (f) { previewUrl = URL.createObjectURL(f); removeProductImage = false; }"
                   class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">

            <template x-if="previewUrl && !removeProductImage">
                <div class="w-full h-full relative">
                    <img :src="previewUrl" alt="Preview Produk" class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-black/50 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                        <p class="text-white font-medium text-sm">Klik untuk Ganti</p>
                    </div>
                </div>
            </template>

            <template x-if="!previewUrl || removeProductImage">
                <div class="text-center p-6 space-y-3">
                    <div class="w-12 h-12 bg-white border border-stone-200 text-brand-ink rounded-full flex items-center justify-center mx-auto">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </div>
                    <p class="text-brand-gray text-sm">Drag &amp; Drop atau <span class="text-brand-pink-600 font-semibold">Klik</span> untuk Unggah</p>
                    <p class="text-xs text-brand-gray">JPG, PNG, WEBP (maks. 5MB)</p>
                </div>
            </template>
        </div>

        @if(!empty($product->image))
            <label class="inline-flex items-center gap-2 text-xs font-medium text-red-600 cursor-pointer">
                <input type="checkbox" name="remove_image" value="1" x-model="removeProductImage" class="rounded border-stone-300 text-red-600 focus:ring-red-500">
                Hapus foto utama produk saat disimpan
            </label>
        @endif
        @error('image')<p class="text-red-500 text-sm mt-1">{{ $message }}</p>@enderror
    </div>
</div>

{{-- BAGIAN VARIAN DINAMIS --}}
<div class="mt-10 pt-8 border-t border-stone-200"
     x-data="{
        presets: @js($presetsForJs),
        variants: @js($initialVariants),
        isManual(v) {
            return !v.size_preset_id || v.size_preset_id === '__manual__';
        },
        selectedPreset(v) {
            if (this.isManual(v)) return null;
            return this.presets.find(p => String(p.id) === String(v.size_preset_id)) || null;
        },
        onSelectSize(v) {
            const p = this.selectedPreset(v);
            if (p) {
                v.name = p.code;
            }
        },
        presetSummary(p) {
            if (!p) return '';
            const berat = p.pack_weight_g ? `${p.pack_weight_g} g` : 'Belum diukur';
            const dimPaket = (p.pack_length_cm && p.pack_width_cm && p.pack_height_cm)
                ? `${p.pack_length_cm} x ${p.pack_width_cm} x ${p.pack_height_cm} cm`
                : 'Belum diukur';
            const datar = (p.flat_width_cm && p.flat_length_cm)
                ? `${p.flat_width_cm} x ${p.flat_length_cm} cm`
                : 'Belum diukur';
            const usia = p.age_recommendation || 'Menyusul';
            return `Berat paket ${berat} · Dimensi paket ${dimPaket} · Datar ${datar} · Usia ${usia}`;
        },
        addVariant() {
            const usedIds = new Set(this.variants.map(v => String(v.size_preset_id || '')));
            const nextPreset = this.presets.find(p => !usedIds.has(String(p.id)));
            this.variants.push({
                id: null,
                size_preset_id: nextPreset ? String(nextPreset.id) : '__manual__',
                name: nextPreset ? nextPreset.code : '',
                price: '',
                stock: 0,
                pack_weight_g: '',
                pack_length_cm: '',
                pack_width_cm: '',
                pack_height_cm: '',
                flat_width_cm: '',
                flat_length_cm: '',
                age_recommendation: '',
                sort_order: this.variants.length,
                is_active: true,
                existing_image_url: null,
                preview_url: null,
                remove_image: false
            });
        },
        removeVariant(index) {
            if (this.variants.length <= 1) return;
            this.variants.splice(index, 1);
        },
        missingWeight(v) {
            if (!v.is_active) return false;
            if (this.isManual(v)) {
                return !(Number(v.pack_weight_g) > 0);
            }
            const p = this.selectedPreset(v);
            return !p || !(Number(p.pack_weight_g) > 0);
        }
     }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
        <div>
            <h2 class="text-xl font-bold font-display text-brand-ink">Varian Ukuran</h2>
            <p class="text-xs text-brand-gray mt-1">
                Pilih preset ukuran agar berat, dimensi, dan usia terisi otomatis, atau pilih "Lainnya (isi manual)" untuk spesifikasi khusus.
            </p>
        </div>
        <button type="button" @click="addVariant()"
                class="px-4 py-2.5 bg-brand-pink-soft text-brand-pink-600 font-semibold rounded-2xl hover:bg-brand-pink-600 hover:text-white transition-colors text-sm">
            + Tambah Varian
        </button>
    </div>

    @if($errors->has('variants') || $errors->has('variants.*'))
        <div class="mb-5 p-4 bg-red-50 border border-red-200 text-red-700 rounded-2xl text-sm">
            Periksa kembali data varian: {{ $errors->first('variants') ?: $errors->first('variants.*') }}
        </div>
    @endif

    @php
        $variantImageErrors = [];
        foreach ($errors->getMessages() as $key => $messages) {
            if (preg_match('/^variants\.(\d+)\.image$/', $key, $m)) {
                $variantImageErrors[(int) $m[1]] = $messages[0];
            }
        }
    @endphp
    <div class="space-y-5" data-variant-image-errors='@json($variantImageErrors)'>
        <template x-for="(v, index) in variants" :key="index">
            <div class="rounded-2xl border border-stone-300 bg-white p-5 shadow-sm space-y-4">
                <input type="hidden" :name="`variants[${index}][id]`" :value="v.id ?? ''">
                <input type="hidden" :name="`variants[${index}][sort_order]`" :value="index">
                <input type="hidden" :name="`variants[${index}][size_preset_id]`" :value="isManual(v) ? '' : v.size_preset_id">
                <input type="hidden" :name="`variants[${index}][custom_specs]`" :value="isManual(v) ? 1 : 0">
                <template x-if="!isManual(v)">
                    <input type="hidden" :name="`variants[${index}][name]`" :value="selectedPreset(v)?.code || v.name">
                </template>

                {{-- Header Kartu Varian --}}
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-stone-200">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="px-3 py-1 rounded-full bg-brand-surface border border-stone-300 text-xs font-bold text-brand-ink" x-text="`Varian #${index + 1}`"></span>

                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-stone-800 cursor-pointer">
                            <input type="hidden" :name="`variants[${index}][is_active]`" value="0">
                            <input type="checkbox" :name="`variants[${index}][is_active]`" value="1" x-model="v.is_active"
                                   class="rounded border-stone-300 text-brand-pink-600 focus:ring-2 focus:ring-brand-pink/20">
                            Aktif
                        </label>

                        <template x-if="missingWeight(v)">
                            <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-[11px] font-semibold border border-amber-200">
                                Peringatan: Berat paket vakum (gram) wajib diisi untuk varian aktif
                            </span>
                        </template>
                    </div>

                    <button type="button" @click="removeVariant(index)" x-show="variants.length > 1"
                            class="text-xs font-semibold text-red-600 hover:text-red-700 hover:underline">
                        Hapus Varian
                    </button>
                </div>

                {{-- Field Inti Varian: Ukuran, Harga, Stok --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-stone-800 mb-1">Ukuran *</label>
                        <select x-model="v.size_preset_id" @change="onSelectSize(v)"
                                class="w-full rounded-xl border-stone-300 bg-white text-stone-900 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 text-sm">
                            <template x-for="p in presets" :key="p.id">
                                <option :value="p.id" x-text="p.code === p.name ? p.code : `${p.code} — ${p.name}`"></option>
                            </template>
                            <option value="__manual__">Lainnya (isi manual)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-800 mb-1">Harga (IDR) *</label>
                        <input type="number" min="0" step="1" :name="`variants[${index}][price]`" x-model="v.price" required
                               placeholder="150000"
                               class="w-full rounded-xl border-stone-300 bg-white text-stone-900 placeholder:text-stone-400 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 text-sm tabular-nums">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-800 mb-1">Stok *</label>
                        <input type="number" min="0" step="1" :name="`variants[${index}][stock]`" x-model="v.stock" required
                               placeholder="10"
                               class="w-full rounded-xl border-stone-300 bg-white text-stone-900 placeholder:text-stone-400 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 text-sm tabular-nums">
                    </div>
                </div>

                {{-- Ringkasan Otomatis (Mode Preset) --}}
                <template x-if="!isManual(v) && selectedPreset(v)">
                    <div class="rounded-2xl border border-brand-gray-light/40 bg-brand-surface p-4 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs sm:text-sm font-medium text-brand-ink" x-text="presetSummary(selectedPreset(v))"></p>
                            <a href="{{ route('admin.size-presets.index') }}"
                               class="text-xs font-semibold text-brand-pink-600 hover:text-brand-ink hover:underline shrink-0">
                                Atur di menu Ukuran &rarr;
                            </a>
                        </div>

                        <template x-if="selectedPreset(v).is_provisional || selectedPreset(v).has_missing_weight">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-amber-800">
                                <svg class="w-4 h-4 shrink-0 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z" />
                                </svg>
                                <span x-show="selectedPreset(v).is_provisional" class="px-2 py-0.5 rounded-full bg-amber-100 border border-amber-200 font-semibold">Sementara</span>
                                <span x-show="selectedPreset(v).has_missing_weight" class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200 font-semibold">Belum diukur</span>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- Input Manual (Mode "Lainnya (isi manual)") --}}
                <template x-if="isManual(v)">
                    <div class="rounded-2xl border border-stone-200 bg-stone-50 p-4 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-stone-800 mb-1">Nama Varian *</label>
                                <input type="text" :name="`variants[${index}][name]`" x-model="v.name" required
                                       placeholder="Mis. Custom / Jumbo"
                                       class="w-full rounded-xl border-stone-300 bg-white text-stone-900 placeholder:text-stone-400 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 text-sm">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-stone-800 mb-1">Berat Paket Vakum (gram) *</label>
                                <input type="number" min="1" step="1" :name="`variants[${index}][pack_weight_g]`" x-model="v.pack_weight_g"
                                       placeholder="500"
                                       class="w-full rounded-xl border-stone-300 bg-white text-stone-900 placeholder:text-stone-400 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 text-sm tabular-nums">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-stone-800 mb-1">Rekomendasi Usia (Opsional)</label>
                                <input type="text" :name="`variants[${index}][age_recommendation]`" x-model="v.age_recommendation"
                                       placeholder="1 - 2 tahun"
                                       class="w-full rounded-xl border-stone-300 bg-white text-stone-900 placeholder:text-stone-400 focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20 text-sm">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-stone-700 mb-1">Panjang Paket (cm)</label>
                                <input type="number" min="1" step="1" :name="`variants[${index}][pack_length_cm]`" x-model="v.pack_length_cm"
                                       class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-xs tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-stone-700 mb-1">Lebar Paket (cm)</label>
                                <input type="number" min="1" step="1" :name="`variants[${index}][pack_width_cm]`" x-model="v.pack_width_cm"
                                       class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-xs tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-stone-700 mb-1">Tinggi Paket (cm)</label>
                                <input type="number" min="1" step="1" :name="`variants[${index}][pack_height_cm]`" x-model="v.pack_height_cm"
                                       class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-xs tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-stone-700 mb-1">Lebar Datar (cm)</label>
                                <input type="number" min="1" step="1" :name="`variants[${index}][flat_width_cm]`" x-model="v.flat_width_cm"
                                       class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-xs tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-stone-700 mb-1">Panjang Datar (cm)</label>
                                <input type="number" min="1" step="1" :name="`variants[${index}][flat_length_cm]`" x-model="v.flat_length_cm"
                                       class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-xs tabular-nums">
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Foto Opsional Per Varian --}}
                <div class="pt-3 border-t border-stone-200 flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="w-16 h-16 rounded-xl bg-stone-50 border border-stone-300 overflow-hidden flex items-center justify-center shrink-0">
                        <template x-if="(v.preview_url || v.existing_image_url) && !v.remove_image">
                            <img :src="v.preview_url || v.existing_image_url" alt="Preview Varian" class="w-full h-full object-cover">
                        </template>
                        <template x-if="(!v.preview_url && !v.existing_image_url) || v.remove_image">
                            <span class="text-[10px] text-brand-gray text-center px-1">No Img</span>
                        </template>
                    </div>
                    <div class="flex-1 space-y-2">
                        <label class="block text-xs font-semibold text-stone-800">Foto Varian (Opsional, JPG/PNG/WEBP maks. 5MB)</label>
                        <input type="file" :name="`variants[${index}][image]`" accept="image/jpeg,image/png,image/webp"
                               @change="const f = $event.target.files[0]; if (f) { v.preview_url = URL.createObjectURL(f); v.remove_image = false; }"
                               class="block w-full text-xs text-brand-gray file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-pink-soft file:text-brand-pink-600 hover:file:bg-brand-pink-600 hover:file:text-white">
                        @if(!empty($variantImageErrors))
                            <template x-if="$el.closest('[data-variant-image-errors]') && JSON.parse($el.closest('[data-variant-image-errors]').dataset.variantImageErrors)[index]">
                                <p class="text-red-500 text-xs mt-1" x-text="JSON.parse($el.closest('[data-variant-image-errors]').dataset.variantImageErrors)[index]"></p>
                            </template>
                        @endif
                        <template x-if="v.existing_image_url">
                            <label class="inline-flex items-center gap-2 text-xs text-red-600 cursor-pointer">
                                <input type="checkbox" :name="`variants[${index}][remove_image]`" value="1" x-model="v.remove_image" class="rounded border-stone-300 text-red-600">
                                Hapus foto varian ini
                            </label>
                        </template>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>

<div class="mt-8 pt-6 border-t border-stone-200 flex justify-end gap-4">
    <a href="{{ route('admin.products.index') }}" class="px-6 py-3 rounded-2xl border border-stone-300 text-brand-ink hover:bg-stone-50 transition-colors font-medium">
        Batal
    </a>
    <button type="submit" class="px-6 py-3 rounded-2xl bg-brand-pink-600 text-white hover:bg-brand-ink hover:shadow-lg transition-all transform hover:-translate-y-1 font-semibold">
        Simpan Produk
    </button>
</div>
