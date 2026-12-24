<x-app-layout>
    <div class="py-10 bg-brand-surface min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-extrabold font-display text-brand-ink tracking-tight">Event / Promo</h1>
                    <p class="text-sm text-brand-gray mt-1">
                        Kelola promo Pay 1 Get 3, Trade-In, dan Promo Satuan. Event yang aktif akan otomatis tampil di Dashboard utama pelanggan dan katalog.
                    </p>
                </div>
                <a href="{{ route('admin.promo-events.create') }}"
                   class="inline-flex items-center justify-center px-5 py-3 bg-brand-pink-600 text-white font-semibold rounded-2xl hover:bg-brand-ink transition-colors text-sm shadow-sm">
                    + Buat Event Baru
                </a>
            </div>

            @if(session('success'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-sm font-medium">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white rounded-2xl border border-brand-gray-light/40 shadow-sm overflow-hidden">
                @if($events->isEmpty())
                    <div class="p-12 text-center space-y-3">
                        <p class="text-brand-ink font-semibold">Belum ada event promo.</p>
                        <p class="text-sm text-brand-gray">Buat event Pay 1 Get 3, Trade-In, atau Promo Satuan untuk mulai menjalankan promo.</p>
                        <a href="{{ route('admin.promo-events.create') }}"
                           class="inline-flex items-center px-4 py-2 bg-brand-pink-soft text-brand-pink-600 font-semibold rounded-xl text-sm hover:bg-brand-pink-600 hover:text-white transition-colors">
                            + Buat Event Pertama
                        </a>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-stone-200 text-sm">
                            <thead class="bg-stone-50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-brand-gray">Event</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-brand-gray">Jenis</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-brand-gray">Ringkasan Diskon</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-brand-gray">Jadwal</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-brand-gray">Status</th>
                                    <th class="px-6 py-4 text-right text-xs font-bold uppercase tracking-wider text-brand-gray">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100 bg-white">
                                @foreach($events as $event)
                                    <tr class="hover:bg-brand-surface/50 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="font-bold text-brand-ink">{{ $event->name }}</div>
                                            @if($event->description)
                                                <div class="text-xs text-brand-gray line-clamp-1 mt-0.5">{{ $event->description }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold
                                                {{ $event->type === 'pay1get3' ? 'bg-brand-pink-soft text-brand-pink-600' : ($event->type === 'trade_in' ? 'bg-brand-cyan-soft text-brand-ink' : 'bg-stone-100 text-brand-ink') }}">
                                                {{ $event->type_label }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-brand-ink">
                                            @if($event->type === 'pay1get3')
                                                <div class="flex flex-wrap gap-1.5">
                                                    @forelse($event->prices as $p)
                                                        <span class="px-2 py-0.5 rounded-lg bg-stone-50 border border-stone-200 text-xs tabular-nums">
                                                            {{ $p->sizePreset?->code ?? '?' }}: {{ \App\Support\Money::idr($p->bundle_price) }}
                                                        </span>
                                                    @empty
                                                        <span class="text-xs text-amber-700">Belum ada harga ukuran</span>
                                                    @endforelse
                                                </div>
                                            @else
                                                <span class="font-semibold tabular-nums">{{ $event->formatDiscountSummary() }}</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-xs text-brand-gray whitespace-nowrap">
                                            @if($event->starts_at || $event->ends_at)
                                                <div>Mulai: {{ $event->starts_at ? $event->starts_at->format('d M Y H:i') : 'Sekarang' }}</div>
                                                <div>Selesai: {{ $event->ends_at ? $event->ends_at->format('d M Y H:i') : 'Tanpa batas' }}</div>
                                            @else
                                                <span>Berlaku saat aktif</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4">
                                            @if($event->isCurrentlyActive())
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Aktif</span>
                                            @elseif($event->is_active)
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Terjadwal / Berakhir</span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-stone-100 text-stone-600">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-2">
                                                <form method="POST" action="{{ route('admin.promo-events.toggle', $event) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                            class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors
                                                                {{ $event->is_active ? 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}">
                                                        {{ $event->is_active ? 'Matikan' : 'Nyalakan' }}
                                                    </button>
                                                </form>
                                                <a href="{{ route('admin.promo-events.edit', $event) }}"
                                                   class="px-3 py-1.5 rounded-xl text-xs font-semibold border border-stone-300 text-brand-ink hover:bg-stone-50">
                                                    Ubah
                                                </a>
                                                <form method="POST" action="{{ route('admin.promo-events.destroy', $event) }}"
                                                      onsubmit="return confirm('Hapus event ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="px-3 py-1.5 rounded-xl text-xs font-semibold border border-red-200 text-red-600 hover:bg-red-50">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if($events->hasPages())
                        <div class="px-6 py-4 border-t border-stone-200">
                            {{ $events->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
