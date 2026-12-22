@extends('layouts.app')

@section('content')
<div class="px-4 py-8 mx-auto max-w-7xl">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-extrabold font-display text-brand-ink">{{ $categoryName }}</h1>
            <p class="text-sm text-brand-gray mt-1">Produk dalam kategori {{ $categoryName }}</p>
        </div>
    </div>

    <!-- Kategori Lainnya -->
    <div class="mb-6">
        <h2 class="mb-3 text-lg font-bold font-display text-brand-ink">Kategori Lainnya</h2>
        <div class="flex flex-wrap gap-2">
            @foreach($categories as $cat)
                @if($cat->id != $category->id)
                    <a href="{{ route('categories.show', $cat->slug) }}" class="px-3 py-2 text-sm font-semibold text-brand-pink-600 bg-brand-pink-soft rounded-xl hover:bg-brand-pink-600 hover:text-white transition-colors">
                        {{ $cat->name }}
                    </a>
                @endif
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($products as $product)
            <div class="flex flex-col h-full overflow-hidden transition-all duration-300 bg-white border group rounded-2xl border-brand-gray-light/40 hover:shadow-lg">

                <a href="{{ route('products.show', $product->slug) }}" class="block relative w-full h-48 overflow-hidden bg-gray-100">
                    <img src="{{ $product->image_url }}"
                         alt="{{ $product->name }}"
                         onerror="this.onerror=null;this.src='{{ asset('images/brand/logo-stacked-dark.png') }}';"
                         class="object-cover w-full h-full transition-transform duration-500 transform group-hover:scale-105">
                </a>

                <div class="flex flex-col flex-grow p-5">
                    <div class="mb-2">
                        <span class="inline-block px-2 py-1 text-xs font-semibold tracking-wider uppercase rounded-md text-brand-ink bg-brand-cyan-soft">
                            {{ $category->name }}
                        </span>
                    </div>

                    <h2 class="mb-1 text-xl font-bold font-display transition-colors text-brand-ink hover:text-brand-pink-600">
                        <a href="{{ route('products.show', $product->slug) }}">
                            {{ $product->name }}
                        </a>
                    </h2>

                    <p class="mb-2 text-lg font-semibold text-brand-ink tabular-nums">
                        {{ $product->price_from !== $product->price_to ? 'Mulai dari ' : '' }}Rp {{ number_format($product->price_from, 0, ',', '.') }}
                    </p>
                    <p class="mb-4 text-xs font-semibold">
                        @if($product->total_stock > 0)
                            <span class="text-brand-pink-600">Stok: {{ $product->total_stock }}</span>
                        @else
                            <span class="text-red-600">Stok habis</span>
                        @endif
                    </p>

                    <div class="pt-4 mt-auto border-t border-gray-100">
                        @if($product->total_stock > 0)
                            <a href="{{ route('products.show', $product->slug) }}" class="block w-full px-4 py-2 font-semibold text-center text-white transition-colors rounded-xl bg-brand-pink-600 hover:bg-brand-ink">
                                {{ $product->has_multiple_variants ? 'Pilih Ukuran' : 'Lihat Produk' }}
                            </a>
                        @else
                            <button type="button" disabled class="block w-full px-4 py-2 font-medium text-center rounded-xl bg-gray-200 text-brand-gray cursor-not-allowed">
                                Stok habis
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center col-span-full">
                <p class="text-lg text-brand-ink">Tidak ada produk dalam kategori ini.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-8">
        {{ $products->links() }}
    </div>
</div>
@endsection
