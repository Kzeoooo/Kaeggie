@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto py-10 px-4 sm:px-6 lg:px-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold font-display text-brand-ink tracking-tight">Preset Ukuran</h1>
            <p class="text-sm text-brand-gray mt-1">
                Kelola spesifikasi standar ukuran (berat paket vakum, dimensi paket, dimensi datar, dan rekomendasi usia).
            </p>
        </div>

        <a href="{{ route('admin.size-presets.create') }}"
           class="inline-flex items-center justify-center px-5 py-3 bg-brand-pink-600 text-white font-semibold rounded-2xl hover:bg-brand-ink transition-colors shadow-sm text-sm">
            + Tambah Ukuran
        </a>
    </div>

    @if(session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-2xl text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-2xl text-sm font-medium">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="bg-white border border-brand-gray-light/40 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-brand-surface text-brand-ink text-xs uppercase tracking-wider font-semibold border-b border-brand-gray-light/40">
                    <tr>
                        <th class="px-5 py-4">Kode</th>
                        <th class="px-5 py-4">Nama</th>
                        <th class="px-5 py-4">Dimensi Datar</th>
                        <th class="px-5 py-4">Rekomendasi Usia</th>
                        <th class="px-5 py-4">Berat Paket</th>
                        <th class="px-5 py-4">Dimensi Paket (P&times;L&times;T)</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($presets as $preset)
                        <tr class="hover:bg-stone-50 transition-colors">
                            <td class="px-5 py-4 font-bold text-brand-ink">{{ $preset->code }}</td>
                            <td class="px-5 py-4 font-semibold text-brand-ink">
                                {{ $preset->name }}
                                <div class="text-xs font-normal text-brand-gray">{{ $preset->variants_count }} varian</div>
                            </td>
                            <td class="px-5 py-4 text-brand-gray tabular-nums">
                                @if($preset->flat_width_cm && $preset->flat_length_cm)
                                    {{ $preset->flat_width_cm }} &times; {{ $preset->flat_length_cm }} cm
                                @else
                                    <span class="text-brand-gray">Menyusul</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-brand-gray">
                                {{ $preset->age_recommendation ?: 'Menyusul' }}
                            </td>
                            <td class="px-5 py-4 text-brand-ink font-semibold tabular-nums">
                                @if($preset->pack_weight_g)
                                    {{ number_format($preset->pack_weight_g, 0, ',', '.') }} g
                                @else
                                    <span class="text-red-600 font-medium">Belum diukur</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-brand-gray tabular-nums">
                                @if($preset->pack_length_cm && $preset->pack_width_cm && $preset->pack_height_cm)
                                    {{ $preset->pack_length_cm }} &times; {{ $preset->pack_width_cm }} &times; {{ $preset->pack_height_cm }} cm
                                @else
                                    <span class="text-brand-gray">Opsional (pakai berat aktual)</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @if($preset->is_active)
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-green-50 text-green-700 border border-green-200">Aktif</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-stone-100 text-stone-700 border border-stone-200">Nonaktif</span>
                                    @endif

                                    @if($preset->is_provisional)
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">Sementara</span>
                                    @endif

                                    @if($preset->hasMissingDimensions())
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-50 text-red-700 border border-red-200">Belum diukur</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('admin.size-presets.edit', $preset) }}"
                                   class="inline-flex items-center px-3 py-1.5 rounded-xl bg-brand-surface border border-stone-300 text-brand-ink text-xs font-semibold hover:border-brand-pink hover:text-brand-pink-600 transition-colors">
                                    Ubah
                                </a>
                                <form action="{{ route('admin.size-presets.destroy', $preset) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Yakin ingin menghapus preset ukuran ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center px-3 py-1.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold hover:bg-red-100 transition-colors">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-brand-gray">
                                Belum ada preset ukuran.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
