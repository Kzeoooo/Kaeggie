<x-app-layout>
    <div class="py-12 animate-fade-up">
        <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8">
            
            <nav class="flex items-center text-sm font-medium text-brand-gray mb-8">
                <a href="{{ route('products.index') }}" class="hover:text-brand-pink-600 transition-colors flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    Back to Shop
                </a>
                <span class="mx-3 text-brand-gray-light">/</span>
                <span class="text-brand-pink-600 font-semibold truncate">{{ $product->name }}</span>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-20 items-start">
                
                <div class="relative group">
                    <div class="aspect-square bg-white rounded-3xl border border-brand-gray-light/40 shadow-xl overflow-hidden relative z-10 flex items-center justify-center p-8">
                        @if($product->image)
                            <img src="{{ Storage::url($product->image) }}" 
                                 alt="{{ $product->name }}" 
                                 class="w-full h-full object-contain hover:scale-110 transition-transform duration-700 ease-out cursor-zoom-in">
                        @else
                            <div class="text-brand-gray flex flex-col items-center">
                                <svg class="w-32 h-32 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                <span class="text-lg font-medium">No Image Available</span>
                            </div>
                        @endif
                    </div>
                    
                    <div class="absolute -top-10 -left-10 w-72 h-72 bg-brand-pink/15 rounded-full blur-3xl -z-0 opacity-0 group-hover:opacity-100 transition-opacity duration-700"></div>
                </div>

                <div class="space-y-8 relative z-10">
                    
                    <div>
                        <div class="flex items-center gap-3 mb-4">
                            @if($product->category)
                                <span class="px-3 py-1 text-xs font-semibold uppercase tracking-wider text-brand-ink bg-brand-cyan-soft border border-brand-cyan/30 rounded-full">
                                    {{ $product->category->name }}
                                </span>
                            @endif
                            @php
                                $avgRating = $product->ratings->avg('rating');
                                $ratingCount = $product->ratings->count();
                            @endphp
                            <div class="flex items-center text-yellow-500 text-sm">
                                ★ <span class="text-brand-ink font-bold ml-1">{{ $avgRating ? number_format($avgRating, 1) : 'Belum ada rating' }}</span>
                                <span class="text-brand-gray ml-2 text-xs font-medium">({{ $ratingCount }} ulasan)</span>
                            </div>
                        </div>

                        <h1 class="text-4xl lg:text-5xl font-extrabold font-display text-brand-ink leading-tight mb-4">
                            {{ $product->name }}
                        </h1>
                        
                        <p class="text-3xl font-bold text-brand-pink-600 tabular-nums">
                            Rp {{ number_format($product->price, 0, ',', '.') }}
                        </p>
                        <div class="mt-3">
                            @if((int) $product->stock > 0)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-brand-cyan-soft text-brand-ink border border-brand-cyan/30">
                                    Stok tersedia: {{ $product->stock }}
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-red-50 text-red-600 border border-red-200">
                                    Stok habis
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="prose prose-stone text-brand-gray leading-relaxed border-t border-b border-brand-gray-light/40 py-6">
                        <p>{{ $product->description ?? 'Tidak ada deskripsi untuk produk ini.' }}</p>
                    </div>

                    <div class="pt-2">
                        @auth
                            @if((int) $product->stock > 0)
                                <form action="{{ route('cart.add') }}" method="POST" class="space-y-6">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    
                                    <div>
                                        <label class="block text-sm font-semibold text-brand-ink mb-2 uppercase tracking-wide">Quantity</label>
                                        <div class="flex items-center w-40 border border-brand-gray-light/60 rounded-2xl bg-white overflow-hidden shadow-sm">
                                            <button type="button" onclick="this.parentNode.querySelector('input[type=number]').stepDown()" class="w-12 h-12 flex items-center justify-center text-brand-gray hover:bg-brand-pink-soft hover:text-brand-ink transition-colors font-bold text-xl">-</button>
                                            <input type="number" name="qty" value="1" min="1" max="{{ min(99, (int) $product->stock) }}" class="w-full h-12 text-center border-none focus:ring-0 text-brand-ink font-bold text-lg appearance-none bg-transparent">
                                            <button type="button" onclick="this.parentNode.querySelector('input[type=number]').stepUp()" class="w-12 h-12 flex items-center justify-center text-brand-gray hover:bg-brand-pink-soft hover:text-brand-ink transition-colors font-bold text-xl">+</button>
                                        </div>
                                    </div>

                                    <button type="submit" class="w-full md:w-auto min-w-[200px] bg-brand-pink-600 text-white font-semibold text-lg py-4 px-8 rounded-2xl shadow-xl hover:bg-brand-ink hover:-translate-y-1 transition-all duration-300 flex items-center justify-center gap-3">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                                        Add to Cart
                                    </button>
                                </form>
                            @else
                                <button type="button" disabled class="w-full md:w-auto min-w-[200px] bg-gray-200 text-brand-gray font-semibold text-lg py-4 px-8 rounded-2xl cursor-not-allowed flex items-center justify-center gap-3">
                                    Stok Habis
                                </button>
                            @endif
                        @else
                            <div class="bg-gray-50 border border-brand-gray-light/40 rounded-2xl p-6 text-center">
                                <p class="text-brand-gray mb-4">Ingin menghadirkan kenyamanan ini untuk si kecil?</p>
                                <a href="{{ route('login') }}" class="inline-block bg-brand-pink-600 text-white font-semibold py-3 px-8 rounded-2xl hover:bg-brand-ink transition-colors shadow-lg">
                                    Login to Buy
                                </a>
                            </div>
                        @endauth
                    </div>

                    <div class="grid grid-cols-2 gap-4 mt-8">
                        <div class="flex items-center gap-3 p-4 rounded-2xl bg-white border border-brand-gray-light/40 shadow-sm hover:shadow-md transition-shadow">
                            <div class="w-10 h-10 rounded-full bg-brand-pink-soft text-brand-pink-600 flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                            </div>
                            <div>
                                <p class="text-sm font-bold text-brand-ink">Baby-Safe</p>
                                <p class="text-xs text-brand-gray">Gentle &amp; Breathable</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 p-4 rounded-2xl bg-white border border-brand-gray-light/40 shadow-sm hover:shadow-md transition-shadow">
                            <div class="w-10 h-10 rounded-full bg-brand-cyan-soft text-brand-ink flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                            </div>
                            <div>
                                <p class="text-sm font-bold text-brand-ink">Parent-Trusted</p>
                                <p class="text-xs text-brand-gray">Quality Checked</p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            {{-- ULASAN & RATING PRODUK --}}
            <div class="mt-16 pt-12 border-t border-brand-gray-light/40 grid grid-cols-1 lg:grid-cols-3 gap-10">
                <div class="lg:col-span-1">
                    <div class="bg-white p-6 rounded-3xl border border-brand-gray-light/40 shadow-sm">
                        <h2 class="text-xl font-bold font-display text-brand-ink mb-2">Tulis Ulasan</h2>
                        <p class="text-sm text-brand-gray mb-5">Bagikan pengalaman Bunda menggunakan produk ini.</p>

                        @if(session('status'))
                            <div class="mb-4 p-3 rounded-xl bg-green-50 border border-green-200 text-green-800 text-sm font-medium">
                                {{ session('status') }}
                            </div>
                        @endif

                        @if($errors->any())
                            <div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-600 text-sm">
                                {{ $errors->first() }}
                            </div>
                        @endif

                        @auth
                            @if($hasReviewed)
                                <div class="p-4 rounded-2xl bg-brand-cyan-soft border border-brand-cyan/30 text-brand-ink text-sm font-medium">
                                    Terima kasih! Anda sudah memberikan ulasan untuk produk ini.
                                </div>
                            @elseif($canReview)
                                <form action="{{ route('products.ratings.store', $product->slug) }}" method="POST" class="space-y-4">
                                    @csrf
                                    <div>
                                        <label for="rating" class="block text-sm font-semibold text-brand-ink mb-1">Rating</label>
                                        <select id="rating" name="rating" required class="w-full rounded-xl border-brand-gray-light/60 focus:border-brand-pink focus:ring-brand-pink bg-gray-50">
                                            <option value="5">★★★★★ (5 - Sangat Nyaman)</option>
                                            <option value="4">★★★★☆ (4 - Nyaman)</option>
                                            <option value="3">★★★☆☆ (3 - Cukup)</option>
                                            <option value="2">★★☆☆☆ (2 - Kurang)</option>
                                            <option value="1">★☆☆☆☆ (1 - Tidak Cocok)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="comment" class="block text-sm font-semibold text-brand-ink mb-1">Komentar (Opsional)</label>
                                        <textarea id="comment" name="comment" rows="3" maxlength="1000" placeholder="Ceritakan kualitas bahan atau kenyamanan si kecil..." class="w-full rounded-xl border-brand-gray-light/60 focus:border-brand-pink focus:ring-brand-pink bg-gray-50">{{ old('comment') }}</textarea>
                                    </div>
                                    <button type="submit" class="w-full py-3 bg-brand-pink-600 text-white font-semibold rounded-2xl hover:bg-brand-ink transition-colors">
                                        Kirim Rating
                                    </button>
                                </form>
                            @else
                                <div class="p-4 rounded-2xl bg-brand-surface border border-brand-gray-light/40 text-brand-gray text-sm space-y-3">
                                    <p>Ulasan hanya dapat diberikan setelah pesanan berisi produk ini berstatus <strong>sampai / selesai</strong>.</p>
                                    <a href="{{ route('orders.index') }}" class="inline-block text-brand-pink-600 font-semibold hover:underline">
                                        Cek Pesanan Saya &rarr;
                                    </a>
                                </div>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="block w-full text-center py-3 bg-brand-pink-soft text-brand-ink font-semibold rounded-2xl border border-brand-pink/30 hover:bg-brand-pink-600 hover:text-white transition-colors">
                                Login untuk Memberi Rating
                            </a>
                        @endauth
                    </div>
                </div>

                <div class="lg:col-span-2 space-y-4">
                    <h2 class="text-xl font-bold font-display text-brand-ink">Ulasan Orang Tua ({{ $ratingCount }})</h2>

                    @forelse($product->ratings as $rating)
                        <div class="bg-white p-5 rounded-2xl border border-brand-gray-light/40 shadow-sm">
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-bold text-brand-ink">{{ $rating->user->name ?? 'Pelanggan Kaeggie' }}</span>
                                <span class="text-yellow-500 text-sm font-bold">{{ str_repeat('★', (int) $rating->rating) }}{{ str_repeat('☆', 5 - (int) $rating->rating) }}</span>
                            </div>
                            @if($rating->comment)
                                <p class="text-brand-gray text-sm leading-relaxed">{{ $rating->comment }}</p>
                            @endif
                            <p class="text-xs text-brand-gray mt-2">{{ $rating->created_at->format('d M Y') }}</p>
                        </div>
                    @empty
                        <div class="bg-white p-8 rounded-2xl border border-dashed border-brand-gray-light text-center text-brand-gray text-sm">
                            Belum ada ulasan untuk produk ini. Jadilah yang pertama memberikan rating!
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>