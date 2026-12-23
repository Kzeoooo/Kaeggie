@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto py-10 px-4 sm:px-6 lg:px-8 space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold font-display text-brand-ink tracking-tight">Ongkir JNE per Provinsi</h1>
            <p class="text-sm text-brand-gray mt-1">
                Asal pengiriman: <strong>{{ config('shipping.origin', 'Jakarta') }} (Cakung)</strong>. Kelola tarif per provinsi atau pengecualian kata kunci kota.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('admin.shipping.rates.seedProvinces') }}" method="POST">
                @csrf
                <button type="submit"
                        class="px-4 py-2.5 rounded-2xl border border-stone-300 bg-white text-brand-ink text-xs font-semibold hover:border-brand-pink transition-colors">
                    Buat baris untuk semua provinsi
                </button>
            </form>
            <a href="{{ route('admin.shipping.rates.template') }}"
               class="px-4 py-2.5 rounded-2xl border border-stone-300 bg-white text-brand-ink text-xs font-semibold hover:border-brand-pink transition-colors">
                Unduh Templat CSV
            </a>
            <a href="{{ route('admin.shipping.rates.export') }}"
               class="px-4 py-2.5 rounded-2xl border border-stone-300 bg-white text-brand-ink text-xs font-semibold hover:border-brand-pink transition-colors">
                Ekspor CSV
            </a>
        </div>
    </div>

    @include('admin.shipping._nav')

    @if($missingProvincesCount > 0)
        <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 font-medium">
            {{ $missingProvincesCount }} provinsi belum punya tarif aktif; pelanggan di provinsi tersebut tidak bisa checkout.
        </div>
    @endif

    @if(session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-2xl text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-2xl text-sm space-y-1">
            @foreach($errors->all() as $err)
                <p>{{ $err }}</p>
            @endforeach
        </div>
    @endif

    {{-- Tambah Tarif & Impor CSV --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <form action="{{ route('admin.shipping.rates.store') }}" method="POST"
              class="lg:col-span-2 bg-white border border-brand-gray-light/40 rounded-2xl p-6 shadow-sm space-y-4">
            @csrf
            <h2 class="text-base font-bold text-brand-ink">Tambah Baris Tarif</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-brand-ink mb-1">Provinsi *</label>
                    <select name="province" required class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-sm focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20">
                        <option value="">-- Pilih Provinsi --</option>
                        @foreach($provinces as $prov)
                            <option value="{{ $prov }}" @selected(old('province') === $prov)>{{ $prov }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-brand-ink mb-1">Layanan *</label>
                    <input type="text" name="service" value="{{ old('service', 'REG') }}" required placeholder="REG"
                           class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-sm focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-brand-ink mb-1">Kata Kunci Kota (Opsional)</label>
                    <input type="text" name="city_keyword" value="{{ old('city_keyword') }}" placeholder="Mis. bekasi"
                           class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-sm focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-brand-ink mb-1">Tarif / kg (IDR)</label>
                    <input type="number" name="rate_per_kg" min="1" value="{{ old('rate_per_kg') }}" placeholder="Contoh: 18000"
                           class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-sm tabular-nums focus:border-brand-pink focus:ring-2 focus:ring-brand-pink/20">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-brand-ink mb-1">Estimasi Min - Maks (hari)</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="etd_min_days" min="1" max="60" value="{{ old('etd_min_days') }}" placeholder="Min"
                               class="w-1/2 rounded-xl border-stone-300 bg-white text-stone-900 text-sm tabular-nums">
                        <input type="number" name="etd_max_days" min="1" max="60" value="{{ old('etd_max_days') }}" placeholder="Maks"
                               class="w-1/2 rounded-xl border-stone-300 bg-white text-stone-900 text-sm tabular-nums">
                    </div>
                </div>
                <div class="flex items-end justify-between gap-3">
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-brand-ink pb-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-stone-300 text-brand-pink-600">
                        Aktif
                    </label>
                    <button type="submit" class="px-5 py-2.5 rounded-2xl bg-brand-pink-600 text-white text-sm font-semibold hover:bg-brand-ink transition-colors">
                        Simpan
                    </button>
                </div>
            </div>
        </form>

        <form action="{{ route('admin.shipping.rates.import') }}" method="POST" enctype="multipart/form-data"
              class="bg-white border border-brand-gray-light/40 rounded-2xl p-6 shadow-sm space-y-4">
            @csrf
            <h2 class="text-base font-bold text-brand-ink">Impor CSV (maks. 2 MB)</h2>
            <p class="text-xs text-brand-gray">
                Kolom: <code>courier, service, province, city_keyword, rate_per_kg, etd_min_days, etd_max_days, is_active</code>. Semua baris divalidasi sebelum disimpan.
            </p>
            <input type="file" name="csv_file" accept=".csv,text/csv" required
                   class="block w-full text-xs text-brand-gray file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-pink-soft file:text-brand-pink-600">
            <button type="submit" class="w-full py-2.5 rounded-2xl bg-brand-ink text-white text-sm font-semibold hover:bg-brand-pink-600 transition-colors">
                Impor CSV
            </button>
        </form>
    </div>

    {{-- Tabel Tarif per Provinsi --}}
    <div class="bg-white border border-brand-gray-light/40 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-brand-surface text-brand-ink text-xs uppercase tracking-wider font-semibold border-b border-brand-gray-light/40">
                    <tr>
                        <th class="px-4 py-3.5">Provinsi</th>
                        <th class="px-4 py-3.5">Layanan</th>
                        <th class="px-4 py-3.5">Kata Kunci Kota</th>
                        <th class="px-4 py-3.5">Tarif / kg (IDR)</th>
                        <th class="px-4 py-3.5">Estimasi (hari)</th>
                        <th class="px-4 py-3.5">Aktif</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($provinces as $province)
                        @php
                            $provinceRates = $ratesByProvince->get($province, collect());
                        @endphp

                        @if($provinceRates->isEmpty())
                            <tr class="bg-stone-50/60">
                                <td class="px-4 py-3 font-semibold text-brand-ink">{{ $province }}</td>
                                <td colspan="6" class="px-4 py-3 text-xs text-amber-800 font-medium">
                                    Belum diisi — tambahkan baris atau klik "Buat baris untuk semua provinsi".
                                </td>
                            </tr>
                        @else
                            @foreach($provinceRates as $rate)
                                <tr class="hover:bg-stone-50">
                                    <td class="px-4 py-3 font-semibold text-brand-ink">
                                        {{ $rate->province }}
                                        @if($rate->notes)
                                            <div class="text-[11px] font-normal text-brand-gray">{{ $rate->notes }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <form id="update-rate-{{ $rate->id }}" action="{{ route('admin.shipping.rates.update', $rate) }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="courier" value="{{ $rate->courier }}">
                                            <input type="hidden" name="province" value="{{ $rate->province }}">
                                            <input type="text" name="service" value="{{ $rate->service }}" required
                                                   class="w-20 rounded-xl border-stone-300 text-xs font-semibold">
                                        </form>
                                    </td>
                                    <td class="px-4 py-3">
                                        <input form="update-rate-{{ $rate->id }}" type="text" name="city_keyword" value="{{ $rate->city_keyword }}" placeholder="Semua kota"
                                               class="w-32 rounded-xl border-stone-300 text-xs">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input form="update-rate-{{ $rate->id }}" type="number" min="1" name="rate_per_kg" value="{{ $rate->rate_per_kg }}" placeholder="Belum diisi"
                                               class="w-28 rounded-xl border-stone-300 text-xs tabular-nums">
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-1">
                                            <input form="update-rate-{{ $rate->id }}" type="number" min="1" max="60" name="etd_min_days" value="{{ $rate->etd_min_days }}" placeholder="Min"
                                                   class="w-14 rounded-xl border-stone-300 text-xs tabular-nums">
                                            <span>-</span>
                                            <input form="update-rate-{{ $rate->id }}" type="number" min="1" max="60" name="etd_max_days" value="{{ $rate->etd_max_days }}" placeholder="Maks"
                                                   class="w-14 rounded-xl border-stone-300 text-xs tabular-nums">
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <input form="update-rate-{{ $rate->id }}" type="hidden" name="is_active" value="0">
                                        <input form="update-rate-{{ $rate->id }}" type="checkbox" name="is_active" value="1" @checked($rate->is_active)
                                               class="rounded border-stone-300 text-brand-pink-600">
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                                        <button form="update-rate-{{ $rate->id }}" type="submit"
                                                class="px-3 py-1.5 rounded-xl bg-brand-surface border border-stone-300 text-xs font-semibold text-brand-ink hover:border-brand-pink">
                                            Simpan
                                        </button>
                                        <form action="{{ route('admin.shipping.rates.destroy', $rate) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Hapus baris tarif ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-3 py-1.5 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700 hover:bg-red-100">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
