@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto py-10 px-4 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-extrabold font-display text-brand-ink mb-6">Keranjang Belanja</h1>

    {{-- Alert Success --}}
    @if(session('success'))
        <div class="mb-6 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-2xl flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- Alert Barang Dibuang/Disesuaikan --}}
    @if(!empty($removedItems))
        <div class="mb-6 bg-amber-50 border border-amber-300 text-amber-900 px-4 py-3 rounded-2xl text-sm space-y-1">
            <p class="font-bold">Beberapa barang di keranjang disesuaikan:</p>
            @foreach($removedItems as $rem)
                <p>&bull; {{ $rem['label'] }} ({{ $rem['qty'] }}x): {{ $rem['reason'] }}</p>
            @endforeach
        </div>
    @endif

    @if(empty($items))
        {{-- Tampilan Kosong --}}
        <div class="text-center py-16 bg-white border border-dashed border-brand-gray-light rounded-2xl shadow-sm">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-brand-pink-soft rounded-full mb-4 text-brand-ink">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            </div>
            <h3 class="text-xl font-bold font-display text-brand-ink">Keranjangmu masih kosong</h3>
            <p class="text-brand-gray mt-2 mb-6">Sepertinya kamu belum menambahkan apapun.</p>
            <a href="{{ route('products.index') }}" class="px-6 py-3 bg-brand-pink-600 text-white font-semibold rounded-2xl hover:bg-brand-ink transition-colors shadow-lg">
                Mulai Belanja
            </a>
        </div>
    @else
        <div class="flex flex-col lg:flex-row gap-8">
            
            {{-- KOLOM KIRI: Daftar Barang --}}
            <div class="lg:w-2/3">
                <div class="bg-white border border-brand-gray-light/40 rounded-2xl shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-brand-surface text-brand-ink text-sm uppercase tracking-wider font-semibold border-b border-brand-gray-light/40">
                                <tr>
                                    <th class="px-6 py-4">Produk</th>
                                    <th class="px-6 py-4">Harga</th>
                                    <th class="px-6 py-4">Qty</th>
                                    <th class="px-6 py-4 text-right">Subtotal</th>
                                    <th class="px-6 py-4"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($items as $it)
                                <tr class="hover:bg-gray-50 transition-colors">
                                    {{-- Thumbnail + Nama Produk + Ukuran --}}
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $it['variant']->image_url }}" alt="{{ $it['product']->name }}" onerror="this.onerror=null;this.src='{{ asset('images/brand/logo-stacked-dark.png') }}';" class="w-14 h-14 rounded-xl object-cover border border-brand-gray-light/40 shrink-0">
                                            <div>
                                                <div class="font-semibold text-brand-ink">{{ $it['product']->name }}</div>
                                                <div class="text-xs text-brand-gray">Ukuran: <span class="font-semibold text-brand-pink-600">{{ $it['variant']->name }}</span></div>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    {{-- Harga Satuan --}}
                                    <td class="px-6 py-4 text-brand-gray tabular-nums">
                                        {{ \App\Support\Money::idr($it['unit_price']) }}
                                    </td>

                                    {{-- Form Update Qty --}}
                                    <td class="px-6 py-4">
                                        <form action="{{ route('cart.update') }}" method="POST" class="flex items-center gap-2">
                                            @csrf
                                            <input type="hidden" name="variant_id" value="{{ $it['variant']->id }}">
                                            
                                            <input type="number" name="qty" value="{{ $it['qty'] }}" min="1" max="{{ min(99, (int) $it['variant']->stock) }}"
                                                   class="w-16 border-brand-gray-light/60 rounded-xl p-2 text-center text-sm focus:ring-brand-pink focus:border-brand-pink">
                                            
                                            {{-- Tombol Update (Checkmark) --}}
                                            <button title="Update Quantity" class="p-2 text-brand-pink-600 hover:text-brand-ink hover:bg-brand-pink-soft rounded-full transition-colors">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                            </button>
                                        </form>
                                    </td>

                                    {{-- Subtotal --}}
                                    <td class="px-6 py-4 text-right font-bold text-brand-ink tabular-nums">
                                        {{ \App\Support\Money::idr($it['line_total']) }}
                                    </td>

                                    {{-- Tombol Hapus (Sampah) --}}
                                    <td class="px-6 py-4 text-right">
                                        <form action="{{ route('cart.remove') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="variant_id" value="{{ $it['variant']->id }}">
                                            <button class="text-red-500 hover:text-red-700 transition-colors p-2 hover:bg-red-50 rounded-xl">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    
                    {{-- Tombol Lanjut Belanja (Mobile/Bawah Tabel) --}}
                    <div class="p-4 bg-gray-50 border-t border-gray-100 lg:hidden">
                        <a href="{{ route('products.index') }}" class="text-sm text-brand-pink-600 hover:text-brand-ink flex items-center gap-1">
                            &larr; Lanjut Belanja
                        </a>
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN: Ringkasan Belanja (Summary) --}}
            <div class="lg:w-1/3">
                <div class="bg-white border border-brand-gray-light/40 rounded-2xl p-6 shadow-sm sticky top-24">
                    <h2 class="text-lg font-bold font-display text-brand-ink mb-4 pb-4 border-b border-brand-gray-light/40">Ringkasan Pesanan</h2>
                    
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-brand-gray">Total Belanja</span>
                        <span class="text-2xl font-bold text-brand-ink tabular-nums">{{ \App\Support\Money::idr($total) }}</span>
                    </div>
                    <p class="text-xs text-brand-gray mb-6 text-right">Pembayaran dalam IDR</p>

                    <div class="space-y-3">
                        <a href="{{ route('checkout.create') }}" class="block w-full py-3 bg-brand-pink-600 text-white text-center font-semibold rounded-2xl hover:bg-brand-ink hover:shadow-lg transition-all transform hover:-translate-y-1">
                            Checkout Sekarang &rarr;
                        </a>
                        
                        <a href="{{ route('products.index') }}" class="block w-full py-3 bg-transparent border border-brand-gray-light/50 text-brand-ink text-center font-medium rounded-2xl hover:bg-brand-surface transition-colors">
                            Lanjut Belanja
                        </a>
                    </div>

                    <div class="mt-6 pt-4 border-t border-gray-100">
                        <div class="flex items-center justify-center gap-2 text-xs text-brand-gray">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                            Transaksi Aman & Terenkripsi
                        </div>
                    </div>
                </div>
            </div>

        </div>
    @endif
</div>
@endsection