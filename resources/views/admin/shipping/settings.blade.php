@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto py-10 px-4 sm:px-6 lg:px-8 space-y-6">
    <div>
        <h1 class="text-3xl font-extrabold font-display text-brand-ink tracking-tight">Pengaturan Ongkir</h1>
        <p class="text-sm text-brand-gray mt-1">Atur cara pembulatan berat, biaya penanganan, gratis ongkir, dan perhitungan volumetrik.</p>
    </div>

    @include('admin.shipping._nav')

    @if(session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-2xl text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-2xl text-sm">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('admin.shipping.settings.update') }}" method="POST"
          class="bg-white border border-brand-gray-light/40 rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">
        @csrf
        @method('PUT')

        <div class="p-4 rounded-2xl border border-stone-200 bg-brand-surface space-y-2">
            <label class="inline-flex items-center gap-3 text-sm font-bold text-brand-ink cursor-pointer">
                <input type="hidden" name="use_volumetric" value="0">
                <input type="checkbox" name="use_volumetric" value="1"
                       @checked(old('use_volumetric', $setting->use_volumetric))
                       class="rounded border-stone-300 text-brand-pink-600 focus:ring-brand-pink">
                Hitung berat volumetrik (volume paket)
            </label>
            <p class="text-xs text-brand-gray leading-relaxed">
                Mati: ongkir hanya dari berat paket. Aktifkan jika JNE ternyata menagih berdasarkan ukuran (volume) paket; kemudian isi dimensi paket di menu Ukuran.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label for="volumetric_divisor" class="block text-sm font-semibold text-brand-ink mb-1">Pembagi Volumetrik</label>
                <input type="number" id="volumetric_divisor" name="volumetric_divisor" min="100" max="50000" required
                       value="{{ old('volumetric_divisor', $setting->volumetric_divisor) }}"
                       class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-sm tabular-nums">
                <p class="text-xs text-brand-gray mt-1">6000 = angka umum kurir darat.</p>
            </div>

            <div>
                <label for="rounding_tolerance_g" class="block text-sm font-semibold text-brand-ink mb-1">Toleransi Pembulatan (gram)</label>
                <input type="number" id="rounding_tolerance_g" name="rounding_tolerance_g" min="0" max="999" required
                       value="{{ old('rounding_tolerance_g', $setting->rounding_tolerance_g) }}"
                       class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-sm tabular-nums">
                <p class="text-xs text-brand-gray mt-1">0 = selalu dibulatkan ke atas, nilai lain mengikuti aturan kurir (konfirmasikan ke JNE).</p>
            </div>

            <div>
                <label for="min_chargeable_kg" class="block text-sm font-semibold text-brand-ink mb-1">Berat Minimal Tertagih (kg)</label>
                <input type="number" id="min_chargeable_kg" name="min_chargeable_kg" min="1" max="100" required
                       value="{{ old('min_chargeable_kg', $setting->min_chargeable_kg) }}"
                       class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-sm tabular-nums">
            </div>

            <div>
                <label for="max_chargeable_kg" class="block text-sm font-semibold text-brand-ink mb-1">Berat Maksimal Tertagih (kg)</label>
                <input type="number" id="max_chargeable_kg" name="max_chargeable_kg" min="1" max="1000" required
                       value="{{ old('max_chargeable_kg', $setting->max_chargeable_kg) }}"
                       class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-sm tabular-nums">
            </div>

            <div>
                <label for="handling_fee" class="block text-sm font-semibold text-brand-ink mb-1">Biaya Penanganan / Packing (IDR)</label>
                <input type="number" id="handling_fee" name="handling_fee" min="0" max="1000000" required
                       value="{{ old('handling_fee', $setting->handling_fee) }}"
                       class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-sm tabular-nums">
            </div>

            <div>
                <label for="free_shipping_min" class="block text-sm font-semibold text-brand-ink mb-1">Minimal Belanja Gratis Ongkir (IDR, Opsional)</label>
                <input type="number" id="free_shipping_min" name="free_shipping_min" min="1" max="100000000"
                       value="{{ old('free_shipping_min', $setting->free_shipping_min) }}"
                       placeholder="Kosongkan jika tidak ada"
                       class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-sm tabular-nums">
                <p class="text-xs text-brand-gray mt-1">Jika tercapai, tarif per kg dibebaskan (biaya penanganan tetap berlaku).</p>
            </div>
        </div>

        <div class="pt-4 border-t border-stone-200 flex justify-end">
            <button type="submit" class="px-6 py-3 rounded-2xl bg-brand-pink-600 text-white text-sm font-semibold hover:bg-brand-ink transition-colors shadow-sm">
                Simpan Pengaturan
            </button>
        </div>
    </form>
</div>
@endsection
