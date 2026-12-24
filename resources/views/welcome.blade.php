<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth overflow-x-hidden">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kaeggie — Comfort &amp; Care for Little Ones</title>
    @include('layouts.partials.head-brand')
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* --- 1. INTRO ANIMATION STYLES --- */
        #intro-overlay {
            position: fixed;
            inset: 0;
            z-index: 9999;
            background-color: #fff8fb;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            transition: transform 1.5s cubic-bezier(0.77, 0, 0.175, 1);
        }

        .intro-text-wrapper {
            overflow: hidden;
        }

        .intro-text {
            transform: translateY(120%);
            opacity: 0;
            animation: textUp 1.2s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards;
        }

        @keyframes textUp {
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .blob {
            position: absolute;
            filter: blur(100px);
            opacity: 0.5;
            animation: moveBlob 15s infinite alternate;
        }

        @keyframes moveBlob {
            0% {
                transform: translate(0, 0) scale(1);
            }

            100% {
                transform: translate(30px, -30px) scale(1.1);
            }
        }

        .slide-out {
            transform: translateY(-100%);
        }

        body.locked {
            overflow: hidden;
        }

        /* --- 2. EXISTING ANIMATIONS --- */
        .animate-gradient-text {
            background-size: 200% auto;
            animation: shine 4s linear infinite;
        }

        @keyframes shine {
            to {
                background-position: 200% center;
            }
        }

        .animate-float {
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-20px);
            }

            100% {
                transform: translateY(0px);
            }
        }

        .reveal {
            opacity: 0;
            transform: translateY(50px);
            transition: all 1s cubic-bezier(0.5, 0, 0, 1);
        }

        .reveal.active {
            opacity: 1;
            transform: translateY(0);
        }

        .delay-100 {
            transition-delay: 0.1s;
        }

        .delay-200 {
            transition-delay: 0.2s;
        }

        .delay-300 {
            transition-delay: 0.3s;
        }

        .marquee-container {
            overflow: hidden;
            white-space: nowrap;
            position: relative;
        }

        .marquee-content {
            display: inline-block;
            animation: marquee 20s linear infinite;
        }

        @keyframes marquee {
            0% {
                transform: translateX(0);
            }

            100% {
                transform: translateX(-50%);
            }
        }

        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        main {
            flex-grow: 1;
        }
    </style>
</head>

<body class="antialiased bg-brand-surface text-brand-ink font-sans overflow-x-hidden locked">

    <div id="intro-overlay">
        <div
            class="blob bg-brand-pink w-[500px] h-[500px] rounded-full top-0 left-0 -translate-x-1/3 -translate-y-1/3 mix-blend-multiply opacity-30">
        </div>
        <div
            class="blob bg-brand-cyan-soft w-[600px] h-[600px] rounded-full bottom-0 right-0 translate-x-1/3 translate-y-1/3 mix-blend-multiply animation-delay-2000">
        </div>
        <div
            class="blob bg-brand-pink-soft w-[400px] h-[400px] rounded-full top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 mix-blend-multiply opacity-60">
        </div>

        <div class="relative z-10 text-center text-brand-ink px-6">
            <div class="intro-text-wrapper mb-2">
                <p class="intro-text text-lg md:text-xl font-bold tracking-[0.4em] text-brand-pink-600 uppercase"
                    style="animation-delay: 0.8s;">
                    Welcome To
                </p>
            </div>

            <div class="intro-text-wrapper mb-4">
                <h1 class="intro-text text-6xl sm:text-7xl md:text-9xl font-extrabold font-display tracking-tight kaeggie-sticker-pink"
                    style="animation-delay: 1.2s;">
                    KAEGGIE
                </h1>
            </div>

            <div class="intro-text-wrapper">
                <p class="intro-text text-xl md:text-2xl font-medium text-brand-gray italic"
                    style="animation-delay: 1.8s;">
                    "Gentle sleep, <span class="text-brand-pink-600 font-bold not-italic">peaceful minds.</span>"
                </p>
            </div>

            <div class="w-32 h-1.5 bg-brand-pink-soft rounded-full mx-auto mt-16 overflow-hidden intro-text"
                style="animation-delay: 2.2s;">
                <div class="h-full bg-brand-pink animate-[loading_3.5s_ease-in-out_forwards]"></div>
            </div>
            <style>
                @keyframes loading {
                    0% {
                        width: 0;
                    }

                    100% {
                        width: 100%;
                    }
                }
            </style>
        </div>
    </div>

    <div id="main-site" class="opacity-0 transition-opacity duration-1000">

        <nav class="flex items-center justify-between p-6 lg:px-16 fixed w-full z-50 bg-brand-surface/85 backdrop-blur-md border-b border-brand-pink-soft transition-all duration-300"
            id="navbar">
            <a href="{{ url('/') }}" class="flex items-center">
                <x-application-logo class="h-10 w-auto" />
            </a>

            <div class="flex items-center gap-6 font-medium">
                @if (Route::has('login'))
                    @auth
                        <a href="{{ url('/dashboard') }}"
                            class="px-4 py-2 rounded-2xl hover:bg-brand-pink-soft text-brand-ink transition font-semibold">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}"
                            class="px-4 py-2 text-brand-ink hover:text-brand-pink-600 transition hidden sm:block font-semibold">Log
                            in</a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                                class="px-8 py-3 rounded-full bg-brand-pink-600 text-white hover:bg-brand-ink transition shadow-lg hover:shadow-brand-pink/30 transform hover:-translate-y-1 font-semibold">Register
                                Now</a>
                        @endif
                    @endauth
                @endif
            </div>
        </nav>

        <main class="pt-2">
            @include('layouts.partials.festive-theme')
            <section class="relative pt-32 pb-20 lg:pt-40 lg:pb-32 px-6 lg:px-20 w-full overflow-hidden">
                <div
                    class="absolute top-0 right-0 w-[500px] h-[500px] bg-brand-pink/15 rounded-full blur-[110px] -z-10 animate-pulse">
                </div>
                <div
                    class="absolute bottom-10 left-0 w-[420px] h-[420px] bg-brand-cyan/20 rounded-full blur-[110px] -z-10">
                </div>

                <div
                    class="flex flex-col-reverse lg:flex-row items-center justify-between gap-16 lg:gap-0 max-w-[1600px] mx-auto">

                    <div class="lg:w-1/2 space-y-8 text-center lg:text-left z-10">
                        <div class="reveal active">
                            <span
                                class="inline-flex items-center gap-2 px-5 py-2 rounded-full bg-brand-cyan-soft text-brand-ink text-sm font-bold tracking-[0.16em] mb-6 border-2 border-brand-cyan/50 uppercase cursor-default shadow-sm">
                                Kaeggie Collection 🐨
                            </span>
                            <h1
                                class="text-5xl sm:text-6xl lg:text-7xl font-extrabold font-display leading-[1.08] tracking-tight mb-3">
                                <span class="kaeggie-sticker-cyan">Kaeggie</span><br>
                                <span class="kaeggie-sticker-pink mt-2">Tidur Nyaman,</span>
                            </h1>
                            <h2 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold font-display leading-tight tracking-tight text-brand-ink mb-4">
                                Hati Tenang.
                            </h2>
                        </div>

                        <p class="text-xl text-brand-gray max-w-lg mx-auto lg:mx-0 leading-relaxed reveal delay-100">
                            Perlengkapan tidur &amp; tumbuh kembang bayi dan anak—dari Magic Pillow, Hugging Pillow dengan
                            silicone teether, hingga Coloring Bolster. Lembut, aman, dan penuh ketenangan untuk orang tua.
                        </p>

                        <div
                            class="flex flex-col sm:flex-row gap-5 justify-center lg:justify-start pt-4 reveal delay-200">
                            <a href="{{ route('register') }}"
                                class="group relative px-10 py-5 bg-brand-pink-600 text-white rounded-2xl font-semibold text-xl overflow-hidden shadow-2xl transition-all hover:scale-105 hover:bg-brand-ink">
                                <span class="relative">Jelajahi Koleksi</span>
                            </a>
                            <a href="#features"
                                class="px-10 py-5 bg-transparent border-2 border-brand-gray-light/50 text-brand-ink rounded-2xl font-semibold text-xl hover:bg-white hover:border-transparent hover:shadow-xl transition-all">
                                Kenali Keunggulan
                            </a>
                        </div>
                    </div>

                    <div class="lg:w-1/2 w-full relative flex justify-end">
                        <div
                            class="absolute top-1/2 right-0 -translate-y-1/2 w-[140%] h-[140%] bg-gradient-to-l from-brand-pink/15 to-transparent rounded-full blur-[120px] -z-10 pointer-events-none">
                        </div>

                        <div class="relative z-10 w-full lg:w-[90%] animate-float">
                            <div
                                class="rounded-[3rem] overflow-hidden shadow-2xl border-8 border-white relative aspect-[4/3] group transform transition-transform hover:scale-[1.02] duration-500">
                                <div
                                    class="absolute inset-0 bg-black/10 group-hover:bg-transparent transition-colors z-10">
                                </div>
                                <picture>
                                    <source srcset="{{ asset('images/showcase.webp') }}" type="image/webp">
                                    <img src="{{ asset('images/showcase.jpg') }}"
                                        width="1152"
                                        height="864"
                                        alt="Kaeggie Baby & Child Sleep Collection"
                                        class="w-full h-full object-cover transform group-hover:scale-110 transition-transform duration-[2s]">
                                </picture>
                            </div>

                            <div
                                class="absolute -bottom-10 -left-10 bg-white p-5 rounded-3xl shadow-xl border-2 border-brand-cyan/40 animate-float delay-300 hidden lg:flex items-center gap-4">
                                <img src="{{ asset('images/brand/koala-hero.jpg') }}"
                                     width="72"
                                     height="72"
                                     alt="Maskot Koala Kaeggie"
                                     class="w-16 h-16 rounded-2xl object-cover bg-brand-surface border border-brand-pink-soft shrink-0">
                                <div>
                                    <p class="font-extrabold font-display text-2xl text-brand-pink-600 leading-none">100%</p>
                                    <p class="text-xs font-bold text-brand-gray uppercase tracking-wider mt-1">Baby-Safe Material</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <div class="w-full overflow-hidden py-12 -my-4">
                <section
                    class="py-6 bg-gradient-to-r from-brand-pink via-brand-pink-600 to-brand-pink text-white border-y-4 border-brand-cyan/70 rotate-1 scale-110 transform origin-center shadow-2xl z-20 relative">
                    <div class="marquee-container">
                        <div class="marquee-content font-extrabold font-display text-3xl sm:text-4xl uppercase tracking-tight">
                            Magic Pillow <span class="text-brand-cyan mx-2">•</span> Hugging Pillow <span class="text-brand-cyan mx-2">•</span> Silicone Teether <span class="text-brand-cyan mx-2">•</span> Coloring Bolster <span class="text-brand-cyan mx-2">•</span> Baby-Safe Materials <span class="text-brand-cyan mx-2">•</span> Kaeggie Official <span class="text-brand-cyan mx-2">•</span>
                            Magic Pillow <span class="text-brand-cyan mx-2">•</span> Hugging Pillow <span class="text-brand-cyan mx-2">•</span> Silicone Teether <span class="text-brand-cyan mx-2">•</span> Coloring Bolster <span class="text-brand-cyan mx-2">•</span> Baby-Safe Materials <span class="text-brand-cyan mx-2">•</span> Kaeggie Official <span class="text-brand-cyan mx-2">•</span>
                        </div>
                    </div>
                </section>
            </div>

            <section id="features" class="py-32 bg-white/50 relative">
                <div class="max-w-[1600px] mx-auto px-6 lg:px-20 relative z-10">
                    <div class="text-center mb-20 reveal">
                        <h2 class="text-5xl font-extrabold font-display text-brand-ink uppercase tracking-tight">Why Parents Trust Kaeggie</h2>
                        <div class="w-24 h-2 bg-brand-pink mx-auto mt-6 rounded-full"></div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 lg:gap-12">
                        <div
                            class="bg-white p-12 rounded-3xl border border-brand-gray-light/30 shadow-xl shadow-gray-200/50 hover:shadow-2xl hover:shadow-brand-pink/15 transition-all duration-500 hover:-translate-y-4 reveal delay-100 group">
                            <div
                                class="w-24 h-24 bg-brand-pink-soft text-brand-pink rounded-3xl flex items-center justify-center mx-auto mb-10 group-hover:rotate-12 transition-transform duration-500">
                                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 3.214L13 21l-2.286-6.857L5 12l5.714-3.214L13 3z">
                                    </path>
                                </svg>
                            </div>
                            <h3 class="text-3xl font-bold font-display text-brand-ink mb-4 text-center">Baby-Safe Material</h3>
                            <p class="text-brand-gray leading-relaxed text-center">Bahan lembut, breathable, dan aman untuk kulit sensitif bayi serta anak-anak.</p>
                        </div>
                        <div
                            class="bg-white p-12 rounded-3xl border border-brand-gray-light/30 shadow-xl shadow-gray-200/50 hover:shadow-2xl hover:shadow-brand-pink/15 transition-all duration-500 hover:-translate-y-4 reveal delay-200 group">
                            <div
                                class="w-24 h-24 bg-brand-pink-soft text-brand-pink rounded-3xl flex items-center justify-center mx-auto mb-10 group-hover:rotate-12 transition-transform duration-500">
                                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                                </svg>
                            </div>
                            <h3 class="text-3xl font-bold font-display text-brand-ink mb-4 text-center">Ergonomic Comfort</h3>
                            <p class="text-brand-gray leading-relaxed text-center">Magic Pillow, Hugging Pillow dengan silicone teether, dan Coloring Bolster untuk tidur &amp; tumbuh kembang optimal.</p>
                        </div>
                        <div
                            class="bg-white p-12 rounded-3xl border border-brand-gray-light/30 shadow-xl shadow-gray-200/50 hover:shadow-2xl hover:shadow-brand-pink/15 transition-all duration-500 hover:-translate-y-4 reveal delay-300 group">
                            <div
                                class="w-24 h-24 bg-brand-pink-soft text-brand-pink rounded-3xl flex items-center justify-center mx-auto mb-10 group-hover:rotate-12 transition-transform duration-500">
                                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z">
                                    </path>
                                </svg>
                            </div>
                            <h3 class="text-3xl font-bold font-display text-brand-ink mb-4 text-center">Peace of Mind</h3>
                            <p class="text-brand-gray leading-relaxed text-center">Kualitas terjaga, transaksi aman, dan pengiriman cepat untuk ketenangan pikiran orang tua.</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="py-32 bg-gradient-to-br from-brand-pink-600 via-[#9f0052] to-[#165b33] relative overflow-hidden group">
                <div
                    class="absolute inset-0 opacity-5 bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGNpcmNsZSBjeD0iMiIgY3k9IjIiIHI9IjIiIGZpbGw9IiNGRkZGRkYiLz48L3N2Zz4=')] group-hover:scale-110 transition-transform duration-[3s]">
                </div>
                <div
                    class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-brand-pink/20 rounded-full blur-[150px]">
                </div>

                <div class="max-w-[1200px] mx-auto text-center px-6 relative z-10 reveal">
                    <h2 class="text-5xl lg:text-7xl font-extrabold font-display text-white mb-10 leading-tight tracking-tight">
                        "Softness they love. <br> <span
                            class="text-transparent bg-clip-text bg-gradient-to-r from-brand-pink-soft to-brand-cyan">Trust
                            you deserve.</span>"
                    </h2>
                    <a href="{{ route('register') }}"
                        class="inline-block px-12 py-6 bg-white text-brand-ink rounded-full font-bold text-2xl hover:bg-brand-pink hover:text-white transition-all shadow-[0_0_40px_rgba(255,255,255,0.25)] hover:shadow-[0_0_60px_rgba(255,29,144,0.45)] transform hover:scale-110">
                        Mulai Belanja &rarr;
                    </a>
                </div>
            </section>
        </main>

        <footer class="bg-white pt-20 pb-10 border-t border-brand-gray-light/30 mt-auto reveal">
            <div class="max-w-[1600px] mx-auto px-6 lg:px-20 grid grid-cols-1 md:grid-cols-4 gap-12 mb-16">
                <div class="col-span-1 md:col-span-2">
                    <div class="mb-6">
                        <x-application-logo variant="dark" class="h-10 w-auto" />
                    </div>
                    <p class="text-brand-gray pr-6 mb-6 text-lg leading-relaxed">
                        Menghadirkan perlengkapan tidur dan tumbuh kembang bayi &amp; anak bernuansa hangat, aman, dan berkualitas tinggi untuk ketenangan pikiran keluarga.
                    </p>
                </div>
                <div>
                    <h4 class="font-bold text-brand-ink mb-8 uppercase tracking-widest text-sm">Koleksi</h4>
                    <ul class="space-y-4 text-brand-gray font-semibold">
                        <li><a href="{{ route('products.index') }}" class="hover:text-brand-pink-600 hover:pl-2 transition-all">Magic Pillow</a>
                        </li>
                        <li><a href="{{ route('products.index') }}" class="hover:text-brand-pink-600 hover:pl-2 transition-all">Hugging Pillow</a>
                        </li>
                        <li><a href="{{ route('products.index') }}" class="hover:text-brand-pink-600 hover:pl-2 transition-all">Coloring Bolster</a>
                        </li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-brand-ink mb-8 uppercase tracking-widest text-sm">Kontak</h4>
                    <ul class="space-y-4 text-brand-gray font-medium">
                        <li class="flex items-center gap-3">
                            <div
                                class="w-8 h-8 rounded-full bg-brand-pink-soft flex items-center justify-center text-brand-pink-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z">
                                    </path>
                                </svg>
                            </div>
                            hello@kaeggie.com
                        </li>
                        <li class="flex items-center gap-3">
                            <div
                                class="w-8 h-8 rounded-full bg-brand-pink-soft flex items-center justify-center text-brand-pink-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z">
                                    </path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                            </div>
                            Indonesia
                        </li>
                    </ul>
                </div>
            </div>
            <div class="text-center py-8 border-t border-brand-gray-light/30 text-sm text-brand-gray font-bold tracking-wider">
                &copy; {{ date('Y') }} Kaeggie. CRAFTED FOR LITTLE DREAMERS.
            </div>
        </footer>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const introOverlay = document.getElementById('intro-overlay');
            const mainSite = document.getElementById('main-site');
            const body = document.body;

            // Durasi diperlama jadi 5.5 detik (5500ms)
            setTimeout(() => {
                introOverlay.classList.add('slide-out');
                mainSite.classList.remove('opacity-0');
                body.classList.remove('locked');
                revealOnScroll();
            }, 5500);

            // Scroll Reveal Logic
            const reveals = document.querySelectorAll('.reveal');

            function revealOnScroll() {
                const windowHeight = window.innerHeight;
                const elementVisible = 150;
                reveals.forEach((reveal) => {
                    const elementTop = reveal.getBoundingClientRect().top;
                    if (elementTop < windowHeight - elementVisible) {
                        reveal.classList.add('active');
                    }
                });
            }
            window.addEventListener('scroll', revealOnScroll);
        });
    </script>
</body>

</html>
