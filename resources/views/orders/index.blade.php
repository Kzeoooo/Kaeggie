@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto py-10 px-4 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-extrabold font-display text-brand-ink mb-8">Riwayat Pesanan</h1>

    <div class="space-y-6">
        @forelse($orders as $order)
        <div class="bg-white border border-brand-gray-light/40 rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow duration-300">
            <div class="flex flex-col md:flex-row justify-between md:items-center gap-4">
                
                <div class="space-y-1">
                    <div class="flex items-center gap-3">
                        <span class="text-lg font-bold text-brand-ink">Order #{{ $order->number }}</span>
                        <span class="px-2 py-1 text-xs font-semibold uppercase bg-brand-cyan-soft text-brand-ink rounded">
                            {{ $order->status ?? 'Processed' }}
                        </span>
                    </div>
                    <p class="text-sm text-brand-gray flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        {{ $order->created_at->format('d M Y, H:i') }} WIB
                    </p>
                    <p class="text-sm text-brand-gray">
                        Penerima: <span class="font-medium text-brand-ink">{{ $order->recipient_name }}</span>
                    </p>
                    @if($order->shipping_service || $order->shipping_chargeable_kg || $order->shipping_etd)
                        <p class="text-xs text-brand-gray">
                            {{ $order->shipping_courier ?: 'JNE' }} {{ $order->shipping_service ?: 'REG' }}
                            @if($order->shipping_weight_g)
                                &middot; Paket {{ number_format($order->shipping_weight_g / 1000, 2, ',', '.') }} kg
                            @endif
                            @if($order->shipping_chargeable_kg)
                                &middot; Ditagih {{ $order->shipping_chargeable_kg }} kg
                            @endif
                            @if($order->shipping_etd)
                                &middot; Est. {{ $order->shipping_etd }}
                            @endif
                        </p>
                    @endif
                </div>

                <div class="flex flex-row md:flex-col justify-between items-center md:items-end gap-4 md:gap-1">
                    <div class="text-right">
                        <span class="text-xs text-brand-gray">Total Belanja</span>
                        <div class="text-xl font-bold text-brand-pink-600 tabular-nums">
                            Rp {{ number_format($order->total, 0, ',', '.') }}
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        @if($order->status === 'delivered')
                            @php
                                $orderProductIds = $order->items->pluck('product_id')->all();
                                $hasPendingReview = count(array_diff($orderProductIds, $ratedProductIds ?? [])) > 0;
                            @endphp
                            @if($hasPendingReview)
                                <a href="{{ route('orders.show', $order) }}#review-section"
                                   class="inline-flex items-center px-4 py-2 bg-brand-pink-600 text-white text-sm font-semibold rounded-xl hover:bg-brand-ink transition-colors">
                                    ★ Beri Rating
                                </a>
                            @else
                                <span class="inline-flex items-center px-3 py-1.5 bg-brand-cyan-soft text-brand-ink border border-brand-cyan/40 text-xs font-semibold rounded-xl">
                                    ✓ Sudah Diulas
                                </span>
                            @endif
                        @endif
                        <a href="{{ route('orders.show', $order) }}" 
                           class="inline-flex items-center px-4 py-2 bg-brand-ink text-white text-sm font-medium rounded-xl hover:bg-brand-pink-600 transition-colors">
                            Lihat Detail &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="text-center py-16 bg-white border border-dashed border-brand-gray-light rounded-2xl">
            <svg class="w-16 h-16 mx-auto text-brand-gray-light mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
            <h3 class="text-lg font-medium text-brand-ink">Belum ada pesanan</h3>
            <p class="text-brand-gray mb-6">Yuk mulai belanja koleksi terbaik kami!</p>
            <a href="{{ route('products.index') }}" class="px-6 py-2.5 bg-brand-pink-600 text-white font-semibold rounded-2xl hover:bg-brand-ink transition-colors">
                Browse Products
            </a>
        </div>
        @endforelse
    </div>

    <div class="mt-8">
        {{ $orders->links() }}
    </div>
</div>
@endsection