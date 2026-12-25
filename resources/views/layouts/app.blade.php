<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Kaeggie — Comfort &amp; Care for Little Ones</title>

        @include('layouts.partials.head-brand')

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-brand-surface text-brand-ink flex flex-col min-h-screen">
        
        <div class="flex-grow">
            @include('layouts.navigation')
            @include('layouts.partials.festive-theme')

            @isset($header)
                <header class="bg-white/50 backdrop-blur-md shadow-sm border-b border-brand-gray-light/40 sticky top-20 z-40">
                    <div class="max-w-[1680px] mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main>
                @if (isset($slot))
                    {{ $slot }}
                @else
                    @yield('content')
                @endif
            </main>
        </div>

        <footer class="bg-gradient-to-br from-[#5a1242] via-[#7a0040] to-[#114b3c] text-white pt-20 pb-10 mt-auto border-t-4 border-brand-cyan/60 relative overflow-hidden">
            
            
            <div class="absolute top-0 left-0 w-72 h-72 bg-brand-cyan/15 rounded-full blur-3xl -ml-20 -mt-20 pointer-events-none"></div>
            <div class="absolute bottom-0 right-0 w-96 h-96 bg-brand-pink/25 rounded-full blur-3xl -mr-20 -mb-20 pointer-events-none"></div>

            <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-12 mb-16">
                    
                    <div class="lg:col-span-4 space-y-6">
                        <a href="{{ url('/') }}" class="inline-block">
                            <x-application-logo variant="light" class="h-10 w-auto" />
                        </a>
                        <h4 class="text-2xl font-bold tracking-tight text-white">Tentang Kaeggie</h4>
                        <p class="text-gray-100 text-sm leading-relaxed pr-6">
                            Perlengkapan tidur dan tumbuh kembang bayi &amp; anak dengan material aman, lembut, dan desain ergonomis—memberi kenyamanan bagi si kecil dan ketenangan pikiran bagi orang tua.
                        </p>
                    </div>

                    <div class="lg:col-span-2">
                        <h4 class="text-lg font-bold text-white mb-6 flex items-center gap-2">
                            <span class="w-8 h-[2px] bg-brand-cyan"></span> Koleksi
                        </h4>
                        <ul class="space-y-3 text-sm text-gray-200">
                            <li><a href="{{ route('products.index') }}" class="hover:text-brand-cyan hover:translate-x-1 transition-all inline-block">Semua Produk</a></li>
                            <li><a href="{{ route('products.index') }}" class="hover:text-brand-cyan hover:translate-x-1 transition-all inline-block">Magic Pillow</a></li>
                            <li><a href="{{ route('products.index') }}" class="hover:text-brand-cyan hover:translate-x-1 transition-all inline-block">Hugging Pillow</a></li>
                            <li><a href="{{ route('products.index') }}" class="hover:text-brand-cyan hover:translate-x-1 transition-all inline-block">Coloring Bolster</a></li>
                        </ul>
                    </div>

                    <div class="lg:col-span-2">
                        <h4 class="text-lg font-bold text-white mb-6 flex items-center gap-2">
                            <span class="w-8 h-[2px] bg-brand-cyan"></span> Bantuan
                        </h4>
                        <ul class="space-y-3 text-sm text-gray-200">
                            <li><a href="{{ route('pages.help') }}" class="hover:text-brand-cyan hover:translate-x-1 transition-all inline-block">Pusat Bantuan</a></li>
                            <li><a href="{{ route('pages.shipping-info') }}" class="hover:text-brand-cyan hover:translate-x-1 transition-all inline-block">Info Pengiriman</a></li>
                            <li><a href="{{ route('pages.warranty') }}" class="hover:text-brand-cyan hover:translate-x-1 transition-all inline-block">Garansi &amp; Retur</a></li>
                            <li><a href="{{ route('pages.contact') }}" class="hover:text-brand-cyan hover:translate-x-1 transition-all inline-block">Hubungi Kami</a></li>
                        </ul>
                    </div>

                    <div class="lg:col-span-4">
                        <h4 class="text-lg font-bold text-white mb-4">Komunitas Ibu &amp; Si Kecil 🐨</h4>
                        <p class="text-gray-100 text-sm mb-6">Ikuti cerita hangat dan tips tidur nyenyak bersama Kaeggie untuk tumbuh kembang buah hati.</p>

                        <div>
                            <p class="text-xs font-bold text-gray-200 uppercase tracking-widest mb-3">Metode Pembayaran</p>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 bg-white/15 border border-white/25 rounded-lg text-[11px] font-bold text-white">QRIS</span>
                                <span class="px-2.5 py-1 bg-white/15 border border-white/25 rounded-lg text-[11px] font-bold text-white">BCA VA</span>
                                <span class="px-2.5 py-1 bg-white/15 border border-white/25 rounded-lg text-[11px] font-bold text-white">BNI VA</span>
                                <span class="px-2.5 py-1 bg-white/15 border border-white/25 rounded-lg text-[11px] font-bold text-white">BRI VA</span>
                                <span class="px-2.5 py-1 bg-white/15 border border-white/25 rounded-lg text-[11px] font-bold text-white">Mandiri Bill</span>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="border-t border-white/10 pt-8 flex flex-col md:flex-row justify-between items-center gap-4 text-sm text-white">
                    <p>&copy; {{ date('Y') }} Kaeggie. All rights reserved.</p>
                    <div class="flex gap-6">
                        <a href="{{ route('pages.privacy') }}" class="text-white hover:text-brand-cyan transition-colors">Kebijakan Privasi</a>
                        <a href="{{ route('pages.terms') }}" class="text-white hover:text-brand-cyan transition-colors">Syarat &amp; Ketentuan</a>
                        <a href="{{ route('pages.contact') }}" class="text-white hover:text-brand-cyan transition-colors">Kontak</a>
                    </div>
                </div>
            </div>
        </footer>

        <x-toast-region />

    </body>
</html>