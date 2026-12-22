@extends('layouts.app')

@section('content')
<div class="px-4 py-8 mx-auto max-w-7xl">
    <div class="text-center mb-12">
        <h1 class="text-4xl font-extrabold font-display text-brand-ink mb-4">Kategori Produk Kaeggie</h1>
        <p class="text-brand-gray text-lg">Jelajahi koleksi perlengkapan tidur &amp; tumbuh kembang bayi dan anak kami</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        @foreach($categories as $category)
            <a href="{{ route('categories.show', $category->slug) }}" class="group bg-white border border-brand-gray-light/40 rounded-3xl p-8 hover:shadow-xl hover:border-brand-pink transition-all duration-300 text-center">
                <div class="w-20 h-20 bg-brand-pink-soft rounded-full flex items-center justify-center mx-auto mb-6 group-hover:bg-brand-pink group-hover:text-white transition-colors">
                    <span class="text-3xl">
                        @if(str_contains($category->slug, 'pillow'))
                            🛏️
                        @elseif(str_contains($category->slug, 'teether') || str_contains($category->slug, 'hugging'))
                            🧸
                        @elseif(str_contains($category->slug, 'bolster') || str_contains($category->slug, 'coloring'))
                            🎨
                        @else
                            🐨
                        @endif
                    </span>
                </div>
                <h3 class="text-2xl font-bold font-display text-brand-ink mb-2">{{ $category->name }}</h3>
                <p class="text-brand-gray mb-4">{{ $category->products->count() }} produk tersedia</p>
                <span class="inline-block text-brand-pink-600 font-semibold group-hover:text-brand-ink transition-colors">
                    Jelajahi Kategori &rarr;
                </span>
            </a>
        @endforeach
    </div>

    <div class="text-center mt-12">
        <a href="{{ route('products.index') }}" class="inline-block px-8 py-4 bg-brand-pink-600 text-white font-semibold rounded-2xl shadow-lg hover:bg-brand-ink transition-colors">
            Lihat Semua Produk
        </a>
    </div>
</div>
@endsection
