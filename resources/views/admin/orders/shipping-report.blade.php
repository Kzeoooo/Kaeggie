@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto py-10 px-4 sm:px-6 lg:px-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold font-display text-brand-ink">Laporan Selisih Ongkir</h1>
            <p class="text-sm text-brand-gray mt-1">Perbandingan ongkir yang ditarik dari pelanggan versus ongkir sebenarnya di gerai JNE.</p>
        </div>
        <a href="{{ route('admin.orders.index') }}" class="text-sm font-semibold text-brand-pink-600 hover:underline">&larr; Kembali ke Manage Orders</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white border border-brand-gray-light/40 rounded-2xl p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase text-brand-gray">Total Ongkir Ditarik</p>
            <p class="text-2xl font-extrabold text-brand-ink tabular-nums mt-1">{{ \App\Support\Money::idr($totalCharged) }}</p>
        </div>
        <div class="bg-white border border-brand-gray-light/40 rounded-2xl p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase text-brand-gray">Total Ongkir Aktual Gerai</p>
            <p class="text-2xl font-extrabold text-brand-ink tabular-nums mt-1">{{ \App\Support\Money::idr($totalActual) }}</p>
        </div>
        <div class="bg-white border border-brand-gray-light/40 rounded-2xl p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase text-brand-gray">Total Selisih (Ditarik - Aktual)</p>
            <p class="text-2xl font-extrabold tabular-nums mt-1 {{ $totalDiff < 0 ? 'text-red-600' : 'text-green-700' }}">
                {{ $totalDiff >= 0 ? '+' : '-' }}{{ \App\Support\Money::idr(abs($totalDiff)) }}
            </p>
        </div>
    </div>

    <div class="bg-white border border-brand-gray-light/40 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-brand-surface text-brand-ink text-xs uppercase tracking-wider border-b border-brand-gray-light/40">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">Order</th>
                        <th class="px-5 py-3.5 font-semibold">Tujuan</th>
                        <th class="px-5 py-3.5 font-semibold">Resi</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Ditarik</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Aktual Gerai</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Selisih</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($orders as $order)
                        @php $diff = (int) $order->shipping_cost - (int) $order->shipping_actual_cost; @endphp
                        <tr>
                            <td class="px-5 py-3.5 font-semibold">
                                <a href="{{ route('admin.orders.show', $order) }}" class="text-brand-pink-600 hover:underline">#{{ $order->number }}</a>
                            </td>
                            <td class="px-5 py-3.5 text-brand-gray">{{ $order->destination_area_name ?: $order->shipping_city ?: '-' }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs">{{ $order->tracking_number ?: '-' }}</td>
                            <td class="px-5 py-3.5 text-right tabular-nums">{{ \App\Support\Money::idr($order->shipping_cost) }}</td>
                            <td class="px-5 py-3.5 text-right tabular-nums">{{ \App\Support\Money::idr($order->shipping_actual_cost) }}</td>
                            <td class="px-5 py-3.5 text-right font-bold tabular-nums {{ $diff < 0 ? 'text-red-600' : 'text-green-700' }}">
                                {{ $diff >= 0 ? '+' : '-' }}{{ \App\Support\Money::idr(abs($diff)) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-brand-gray">
                                Belum ada pesanan dengan catatan ongkir aktual gerai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
