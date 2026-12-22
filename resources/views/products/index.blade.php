@extends('layouts.app')

@section('content')
<div class="py-12 animate-fade-up">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8">

        <div class="text-center max-w-2xl mx-auto mb-12">
            @if(isset($categoryName))
                <span class="text-brand-pink-600 font-bold tracking-widest uppercase text-sm mb-2 block">Category</span>
                <h1 class="text-4xl md:text-5xl font-extrabold font-display text-brand-ink mb-4">{{ $categoryName }}</h1>
                <p class="text-brand-gray">Menampilkan koleksi terbaik dari kategori {{ $categoryName }}</p>
            @else
                <h1 class="text-4xl md:text-5xl font-extrabold font-display text-brand-ink mb-4">Kaeggie Collection 🐨</h1>
                <p class="text-brand-gray text-lg">Temukan perlengkapan tidur dan tumbuh kembang bayi &amp; anak yang lembut, aman, dan berkualitas tinggi.</p>
            @endif
        </div>

        <div class="bg-white p-4 rounded-3xl shadow-lg border border-brand-gray-light/40 mb-12 relative z-20">
            <form method="GET" action="{{ route('products.index') }}" class="flex flex-col md:flex-row gap-4 items-center">

                <div class="relative flex-grow w-full md:w-auto">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <svg class="w-5 h-5 text-brand-gray" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <input
                        type="text"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Cari Magic Pillow, Hugging Pillow, Coloring Bolster..."
                        class="w-full pl-12 pr-4 py-3 bg-gray-50 border-transparent focus:bg-white focus:border-brand-pink focus:ring-brand-pink rounded-2xl transition-all duration-300"
                    >
                </div>

                <div class="relative w-full md:w-64">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <svg class="w-5 h-5 text-brand-gray" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"></path>
                        </svg>
                    </div>
                    <select
                        name="category_id"
                        class="w-full pl-12 pr-8 py-3 bg-gray-50 border-transparent focus:bg-white focus:border-brand-pink focus:ring-brand-pink rounded-2xl appearance-none cursor-pointer transition-all duration-300"
                    >
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button class="w-full md:w-auto px-8 py-3 bg-brand-pink-600 text-white font-semibold rounded-2xl hover:bg-brand-ink transition-all duration-300 shadow-md hover:shadow-lg transform hover:-translate-y-1">
                    Search
                </button>
            </form>
        </div>

        @if(isset($apiStatus) && $apiStatus === 'failed')
            <div class="mb-8 bg-red-100 border border-red-200 text-red-700 px-6 py-4 rounded-2xl">
                {{ $errorMessage ?? 'Gagal mengambil data kurs dari API.' }}
            </div>
        @elseif(isset($currency) && $currency !== 'IDR')
            <div class="mb-8 bg-green-100 border border-green-200 text-green-700 px-6 py-4 rounded-2xl">
                Kurs berhasil diambil. Nilai tukar IDR ke {{ $currency }}: {{ $rate }}
            </div>
        @endif

        <div class="flex flex-wrap justify-between items-center gap-3 mb-12">
            <div class="flex flex-wrap justify-center gap-3">
                <a href="{{ route('products.index') }}"
                   class="px-5 py-2 rounded-full text-sm font-semibold transition-all duration-300 {{ !request('category_id') && !request()->routeIs('categories.show') ? 'bg-brand-pink-600 text-white shadow-md' : 'bg-white text-brand-gray hover:bg-brand-pink-soft hover:text-brand-ink border border-brand-gray-light/40' }}">
                    All
                </a>

                @foreach($categories as $cat)
                    <a href="{{ route('categories.show', $cat->slug) }}"
                       class="px-5 py-2 rounded-full text-sm font-semibold transition-all duration-300 border border-brand-gray-light/40 {{ request()->url() == route('categories.show', $cat->slug) ? 'bg-brand-pink-600 text-white shadow-md' : 'bg-white text-brand-gray hover:bg-brand-pink-soft hover:text-brand-ink' }}">
                        {{ $cat->name }}
                    </a>
                @endforeach
            </div>

            <div class="text-sm font-semibold text-brand-ink">
                Mata uang aktif: <span class="text-brand-pink-600">{{ $currency ?? 'IDR' }}</span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
            @forelse($products as $product)
                <div class="group relative bg-white rounded-3xl border border-brand-gray-light/40 overflow-hidden hover:shadow-2xl hover:shadow-brand-pink/10 transition-all duration-500 hover:-translate-y-2 flex flex-col h-full">

                    <a href="{{ route('products.show', $product->slug) }}" class="block relative aspect-square overflow-hidden bg-gray-50 p-6 flex items-center justify-center">
                        @if($product->image)
                            <img src="{{ asset('storage/' . $product->image) }}"
                                 alt="{{ $product->name }}"
                                 class="w-full h-full object-contain group-hover:scale-110 transition-transform duration-700 ease-in-out">
                        @else
                            <div class="flex flex-col items-center justify-center text-brand-gray">
                                <svg class="w-16 h-16 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                <span class="text-xs">No Image</span>
                            </div>
                        @endif

                        @if($product->category)
                            <div class="absolute top-4 left-4">
                                <span class="px-3 py-1 bg-brand-cyan-soft/95 backdrop-blur-sm border border-brand-cyan/30 rounded-full text-[10px] font-bold uppercase tracking-wider text-brand-ink shadow-sm">
                                    {{ $product->category->name }}
                                </span>
                            </div>
                        @endif
                    </a>

                    <div class="p-6 flex flex-col flex-grow">
                        <h3 class="font-bold font-display text-lg text-brand-ink mb-2 leading-tight line-clamp-2 group-hover:text-brand-pink-600 transition-colors">
                            <a href="{{ route('products.show', $product->slug) }}">
                                {{ $product->name }}
                            </a>
                        </h3>

                        <p class="text-xl font-extrabold text-brand-pink-600 mb-2 tabular-nums">
                            @if(($currency ?? 'IDR') === 'IDR')
                                Rp {{ number_format($product->price, 0, ',', '.') }}
                            @else
                                {{ $currency }} {{ number_format($product->converted_price, 2) }}
                            @endif
                        </p>

                        <p class="text-xs font-semibold mb-4">
                            @if((int) $product->stock > 0)
                                <span class="text-brand-ink">Stok: {{ $product->stock }}</span>
                            @else
                                <span class="text-red-600">Stok habis</span>
                            @endif
                        </p>

                        <div class="mt-auto pt-4 border-t border-gray-100">
                            @auth
                                @if((int) $product->stock > 0)
                                    <form action="{{ route('cart.add') }}" method="POST" class="flex gap-2">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                                        <input
                                            type="number"
                                            name="qty"
                                            value="1"
                                            min="1"
                                            max="{{ min(99, (int) $product->stock) }}"
                                            class="w-14 text-center bg-gray-50 border-transparent rounded-xl focus:bg-white focus:border-brand-pink focus:ring-brand-pink font-semibold text-brand-ink"
                                        >

                                        <button class="flex-1 bg-brand-pink-600 text-white font-semibold py-3 rounded-2xl hover:bg-brand-ink transition-colors flex items-center justify-center gap-2 group/btn">
                                            <span>Add</span>
                                            <svg class="w-4 h-4 group-hover/btn:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                                            </svg>
                                        </button>
                                    </form>
                                @else
                                    <button type="button" disabled class="w-full bg-gray-200 text-brand-gray font-semibold py-3 rounded-2xl cursor-not-allowed">
                                        Stok habis
                                    </button>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="block w-full text-center py-3 border border-brand-gray-light/50 rounded-2xl text-sm font-semibold text-brand-ink hover:bg-brand-pink-soft hover:border-brand-pink transition-colors">
                                    Login to Buy
                                </a>
                            @endauth
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-20 text-center">
                    <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <svg class="w-10 h-10 text-brand-gray" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold font-display text-brand-ink mb-2">Oops! Produk tidak ditemukan.</h3>
                    <p class="text-brand-gray">Coba kata kunci lain atau reset filter kategori.</p>
                    <a href="{{ route('products.index') }}" class="inline-block mt-6 px-6 py-2.5 bg-brand-pink-600 text-white rounded-2xl font-semibold hover:bg-brand-ink transition-colors">
                        Reset Filter
                    </a>
                </div>
            @endforelse
        </div>

        <div class="mt-16">
            {{ $products->appends(request()->query())->links() }}
        </div>
    </div>
</div>
@endsection
