@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto py-10 px-4 sm:px-6 lg:px-8 space-y-6">
    <div>
        <h1 class="text-3xl font-extrabold font-display text-brand-ink tracking-tight">Pengaturan Ongkir</h1>
        <p class="text-sm text-brand-gray mt-1">
            Tarif pengiriman JNE diambil real-time dari Biteship. Atur biaya penanganan dan batas minimal gratis ongkir di sini.
        </p>
    </div>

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

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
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
                <p class="text-xs text-brand-gray mt-1">Jika tercapai, biaya ongkir dibebaskan (biaya penanganan tetap berlaku).</p>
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
