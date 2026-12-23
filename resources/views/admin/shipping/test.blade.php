@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto py-10 px-4 sm:px-6 lg:px-8 space-y-6">
    <div>
        <h1 class="text-3xl font-extrabold font-display text-brand-ink tracking-tight">Uji Kalkulator Ongkir</h1>
        <p class="text-sm text-brand-gray mt-1">Simulasikan perhitungan ongkir tanpa membuat pesanan untuk kalibrasi dengan tarif JNE.</p>
    </div>

    @include('admin.shipping._nav')

    @php
        $initialRows = ! empty($submittedItems) ? $submittedItems : [
            ['variant_id' => $variants->first()?->id, 'qty' => 1],
        ];
    @endphp

    <form action="{{ route('admin.shipping.test') }}" method="POST"
          x-data="{ rows: @js($initialRows), addRow() { this.rows.push({ variant_id: @js($variants->first()?->id), qty: 1 }); } }"
          class="bg-white border border-brand-gray-light/40 rounded-2xl p-6 shadow-sm space-y-5">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-brand-ink mb-1">Provinsi Tujuan *</label>
                <select name="province" required class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-sm">
                    <option value="">-- Pilih Provinsi --</option>
                    @foreach($provinces as $prov)
                        <option value="{{ $prov }}" @selected($selectedProvince === $prov)>{{ $prov }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-brand-ink mb-1">Kota / Kabupaten *</label>
                <input type="text" name="city" value="{{ $selectedCity }}" required placeholder="Contoh: Kota Bekasi"
                       class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-sm">
            </div>
        </div>

        <div class="space-y-3 pt-3 border-t border-stone-200">
            <div class="flex items-center justify-between">
                <label class="text-sm font-semibold text-brand-ink">Item Simulasi</label>
                <button type="button" @click="addRow()" class="text-xs font-semibold text-brand-pink-600 hover:underline">
                    + Tambah Baris
                </button>
            </div>

            <template x-for="(row, idx) in rows" :key="idx">
                <div class="flex flex-col sm:flex-row gap-3 items-center">
                    <select :name="`items[${idx}][variant_id]`" x-model="row.variant_id" required
                            class="flex-1 w-full rounded-xl border-stone-300 bg-white text-stone-900 text-sm">
                        @foreach($variants as $v)
                            <option value="{{ $v->id }}">
                                {{ $v->product?->name }} — {{ $v->name }} (Rp {{ number_format($v->price, 0, ',', '.') }}, {{ $v->effective_pack_weight_g ?? 0 }} g)
                            </option>
                        @endforeach
                    </select>
                    <input type="number" min="1" max="99" :name="`items[${idx}][qty]`" x-model="row.qty" required
                           class="w-full sm:w-24 rounded-xl border-stone-300 bg-white text-stone-900 text-sm tabular-nums">
                    <button type="button" x-show="rows.length > 1" @click="rows.splice(idx, 1)"
                            class="text-xs font-semibold text-red-600 hover:underline">
                        Hapus
                    </button>
                </div>
            </template>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-6 py-3 rounded-2xl bg-brand-pink-600 text-white text-sm font-semibold hover:bg-brand-ink transition-colors">
                Hitung Simulasi Ongkir
            </button>
        </div>
    </form>

    @if($error)
        <div class="bg-amber-50 border border-amber-300 text-amber-900 px-5 py-4 rounded-2xl text-sm font-medium">
            Peringatan: {{ $error }}
        </div>
    @endif

    @if($result)
        <div class="bg-white border border-brand-gray-light/40 rounded-2xl p-6 shadow-sm space-y-4">
            <h2 class="text-lg font-bold font-display text-brand-ink">Hasil Simulasi</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="p-4 rounded-xl bg-brand-surface space-y-1.5">
                    <p><span class="text-brand-gray">Tarif dipakai:</span>
                        <strong>{{ $result['rate']->city_keyword ? 'Kata kunci kota: ' . $result['rate']->city_keyword : 'Tarif tingkat provinsi' }}</strong>
                    </p>
                    <p><span class="text-brand-gray">Layanan:</span> <strong>{{ $result['courier'] }} {{ $result['service'] }}</strong></p>
                    <p><span class="text-brand-gray">Estimasi:</span> <strong>{{ $result['etd'] ?? '-' }}</strong></p>
                    <p><span class="text-brand-gray">Tarif per kg:</span> <strong class="tabular-nums">Rp {{ number_format($result['rate_per_kg'], 0, ',', '.') }}</strong></p>
                </div>

                <div class="p-4 rounded-xl bg-brand-surface space-y-1.5">
                    <p><span class="text-brand-gray">Berat paket aktual:</span> <strong class="tabular-nums">{{ number_format($result['actual_weight_g'], 0, ',', '.') }} g</strong></p>
                    <p><span class="text-brand-gray">Info volumetrik:</span>
                        <strong class="tabular-nums">{{ number_format($result['volumetric_info_g'], 0, ',', '.') }} g</strong>
                        <span class="text-xs text-brand-gray">
                            ({{ $setting->use_volumetric ? 'Dipakai' : 'Tidak memengaruhi ongkir saat saklar volumetrik mati' }})
                        </span>
                    </p>
                    <p><span class="text-brand-gray">Berat tertagih:</span> <strong class="tabular-nums">{{ $result['chargeable_kg'] }} kg</strong></p>
                    <p><span class="text-brand-gray">Biaya penanganan:</span> <strong class="tabular-nums">Rp {{ number_format($result['handling_fee'], 0, ',', '.') }}</strong></p>
                    <p><span class="text-brand-gray">Gratis ongkir:</span> <strong>{{ $result['free_shipping_applied'] ? 'Ya' : 'Tidak' }}</strong></p>
                </div>
            </div>

            <div class="pt-3 border-t border-stone-200 flex items-center justify-between">
                <span class="font-bold text-brand-ink">Total Ongkir</span>
                <span class="text-2xl font-extrabold font-display text-brand-pink-600 tabular-nums">
                    Rp {{ number_format($result['shipping_cost'], 0, ',', '.') }}
                </span>
            </div>
        </div>
    @endif
</div>
@endsection
