@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto py-10 px-4 sm:px-6 lg:px-8 space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-extrabold font-display text-brand-ink tracking-tight">Ubah Preset Ukuran: {{ $sizePreset->code }}</h1>
            <p class="text-sm text-brand-gray mt-1">Perubahan pada preset akan langsung berlaku untuk semua varian yang terhubung.</p>
        </div>
        <a href="{{ route('admin.size-presets.index') }}" class="text-sm font-semibold text-brand-ink hover:text-brand-pink-600">&larr; Kembali</a>
    </div>

    <form action="{{ route('admin.size-presets.update', $sizePreset) }}" method="POST"
          class="bg-white border border-brand-gray-light/40 rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">
        @csrf
        @method('PUT')
        @include('admin.size-presets._form')

        <div class="pt-4 border-t border-stone-200 flex justify-end gap-3">
            <a href="{{ route('admin.size-presets.index') }}"
               class="px-5 py-2.5 rounded-2xl border border-stone-300 text-brand-ink text-sm font-semibold hover:bg-stone-50">
                Batal
            </a>
            <button type="submit"
                    class="px-6 py-2.5 rounded-2xl bg-brand-pink-600 text-white text-sm font-semibold hover:bg-brand-ink transition-colors shadow-sm">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
