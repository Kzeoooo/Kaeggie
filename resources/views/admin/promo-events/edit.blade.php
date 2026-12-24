<x-app-layout>
    <div class="py-10 bg-brand-surface min-h-screen">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div>
                <a href="{{ route('admin.promo-events.index') }}" class="text-sm font-semibold text-brand-pink-600 hover:underline">&larr; Kembali ke Event / Promo</a>
                <h1 class="text-3xl font-extrabold font-display text-brand-ink tracking-tight mt-2">Ubah Event: {{ $promoEvent->name }}</h1>
                <p class="text-sm text-brand-gray mt-1">Perubahan langsung berlaku pada checkout baru setelah disimpan.</p>
            </div>

            <form method="POST" action="{{ route('admin.promo-events.update', $promoEvent) }}" class="bg-white rounded-2xl border border-brand-gray-light/40 shadow-sm p-6 sm:p-8 space-y-6">
                @csrf
                @method('PUT')
                @include('admin.promo-events._form')

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-stone-200">
                    <a href="{{ route('admin.promo-events.index') }}"
                       class="px-5 py-2.5 rounded-2xl border border-stone-300 text-brand-ink font-semibold text-sm hover:bg-stone-50">
                        Batal
                    </a>
                    <button type="submit"
                            class="px-6 py-2.5 rounded-2xl bg-brand-pink-600 text-white font-semibold text-sm hover:bg-brand-ink transition-colors">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
