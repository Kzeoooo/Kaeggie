<div class="space-y-8 animate-fade-up">

    <div class="relative overflow-hidden rounded-3xl bg-brand-ink shadow-xl">
        <div class="absolute top-0 right-0 -mt-10 -mr-10 w-64 h-64 bg-white/10 rounded-full blur-3xl"></div>
        <div class="absolute bottom-0 left-0 -mb-10 -ml-10 w-40 h-40 bg-brand-pink/20 rounded-full blur-2xl"></div>
        <div class="relative p-8 sm:p-10 text-white flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h3 class="text-3xl font-extrabold font-display tracking-tight">Kaeggie Admin Dashboard</h3>
                <p class="mt-2 text-gray-200 text-lg">Selamat datang kembali! 🐨 Berikut ringkasan aktivitas toko Kaeggie hari ini.</p>
            </div>
            <div class="bg-white/10 backdrop-blur-sm border border-white/20 px-4 py-2 rounded-xl text-sm font-medium">
                {{ now()->format('l, d M Y') }}
            </div>
        </div>
    </div>

    @if(($missingShippingProvincesCount ?? 0) > 0)
        <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z" />
                    </svg>
                </div>
                <div>
                    <h4 class="font-bold text-amber-900 text-sm sm:text-base">
                        {{ $missingShippingProvincesCount }} provinsi belum punya tarif aktif
                    </h4>
                    <p class="text-sm text-amber-800 mt-0.5">
                        Pelanggan di provinsi tersebut tidak bisa checkout sebelum tarif JNE diisi dan diaktifkan.
                    </p>
                </div>
            </div>
            <a href="{{ route('admin.shipping.rates.index') }}"
               class="inline-flex items-center justify-center px-4 py-2.5 rounded-2xl bg-brand-pink-600 text-white text-sm font-semibold hover:bg-brand-ink transition-colors shrink-0">
                Atur Tarif Ongkir &rarr;
            </a>
        </div>
    @endif

    @if(($incompleteSizePresetsCount ?? 0) > 0)
        <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z" />
                    </svg>
                </div>
                <div>
                    <h4 class="font-bold text-amber-900 text-sm sm:text-base">
                        Data Preset Ukuran Belum Lengkap ({{ $incompleteSizePresetsCount }} preset aktif)
                    </h4>
                    <p class="text-sm text-amber-800 mt-0.5">
                        Masih ada preset ukuran aktif yang berstatus <strong>Sementara</strong> atau berat paketnya <strong>Belum diukur</strong>. Lengkapi agar ongkir JNE akurat.
                    </p>
                </div>
            </div>
            <a href="{{ route('admin.size-presets.index') }}"
               class="inline-flex items-center justify-center px-4 py-2.5 rounded-2xl bg-brand-pink-600 text-white text-sm font-semibold hover:bg-brand-ink transition-colors shrink-0">
                Kelola Ukuran &rarr;
            </a>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <a href="{{ route('admin.products.index') }}" class="group bg-white border border-brand-gray-light/40 rounded-2xl p-6 hover:shadow-lg hover:border-brand-ink/40 transition-all duration-300">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-brand-gray uppercase tracking-wider">Products</p>
                    <p class="text-3xl font-extrabold font-display text-brand-ink mt-1 group-hover:scale-110 origin-left transition-transform tabular-nums">{{ $totalProducts ?? 0 }}</p>
                </div>
                <div class="w-12 h-12 bg-gray-100 rounded-2xl flex items-center justify-center text-brand-ink group-hover:bg-brand-ink group-hover:text-white transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                </div>
            </div>
            <div class="mt-4 flex items-center text-xs text-brand-gray font-medium">
                <span class="text-brand-pink-600 font-semibold">In Catalog</span>
            </div>
        </a>
        <a href="{{ route('admin.categories.index') }}" class="group bg-white border border-brand-gray-light/40 rounded-2xl p-6 hover:shadow-lg hover:border-brand-ink/40 transition-all duration-300">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-brand-gray uppercase tracking-wider">Categories</p>
                    <p class="text-3xl font-extrabold font-display text-brand-ink mt-1 group-hover:scale-110 origin-left transition-transform tabular-nums">{{ $totalCategories ?? 0 }}</p>
                </div>
                <div class="w-12 h-12 bg-gray-100 rounded-2xl flex items-center justify-center text-brand-ink group-hover:bg-brand-ink group-hover:text-white transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                </div>
            </div>
            <div class="mt-4 flex items-center text-xs text-brand-gray font-medium">
                <span class="text-brand-pink-600 font-semibold">Active</span>
            </div>
        </a>
        <a href="{{ route('admin.users.index') }}" class="group bg-white border border-brand-gray-light/40 rounded-2xl p-6 hover:shadow-lg hover:border-brand-ink/40 transition-all duration-300">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-brand-gray uppercase tracking-wider">Total Users</p>
                    <p class="text-3xl font-extrabold font-display text-brand-ink mt-1 group-hover:scale-110 origin-left transition-transform tabular-nums">{{ $totalUsers ?? 0 }}</p>
                </div>
                <div class="w-12 h-12 bg-gray-100 rounded-2xl flex items-center justify-center text-brand-ink group-hover:bg-brand-ink group-hover:text-white transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                </div>
            </div>
            <div class="mt-4 flex items-center text-xs text-brand-gray font-medium">
                <span class="text-green-600 font-semibold">+{{ $newUsersCount ?? 0 }} New</span>
                <span class="mx-2">•</span>
                <span>This Month</span>
            </div>
        </a>
        <a href="{{ route('admin.orders.index') }}" class="group bg-white border border-brand-gray-light/40 rounded-2xl p-6 hover:shadow-lg hover:border-brand-ink/40 transition-all duration-300">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-brand-gray uppercase tracking-wider">Total Orders</p>
                    <p class="text-3xl font-extrabold font-display text-brand-ink mt-1 group-hover:scale-110 origin-left transition-transform tabular-nums">{{ $totalOrders ?? 0 }}</p>
                </div>
                <div class="w-12 h-12 bg-gray-100 rounded-2xl flex items-center justify-center text-brand-ink group-hover:bg-brand-ink group-hover:text-white transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                </div>
            </div>
            <div class="mt-4 flex items-center text-xs text-brand-gray font-medium">
                <span class="text-brand-ink font-semibold tabular-nums">Revenue: Rp {{ number_format($totalRevenue ?? 0, 0, ',', '.') }}</span>
            </div>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">

        <div class="lg:col-span-2">
            <div class="flex items-center justify-between mb-6">
                <h4 class="text-xl font-bold font-display text-brand-ink flex items-center gap-2">
                    <span class="w-2 h-8 bg-brand-pink rounded-full"></span>
                    Recent Products
                </h4>
                <a href="{{ route('admin.products.index') }}" class="text-sm font-semibold text-brand-pink-600 hover:text-brand-ink hover:underline transition-colors">View All &rarr;</a>
            </div>

            <div class="bg-white border border-brand-gray-light/40 rounded-2xl overflow-hidden shadow-sm">
                <div class="divide-y divide-gray-100">
                    @forelse($recentProducts ?? [] as $product)
                        <a href="{{ route('admin.products.edit', $product) }}" class="block p-4 hover:bg-gray-50 transition-colors group">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-4">
                                    <div class="h-16 w-16 rounded-xl overflow-hidden bg-gray-100 border border-gray-200 group-hover:border-brand-pink transition-colors">
                                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                    </div>
                                    <div>
                                        <p class="font-semibold text-brand-ink group-hover:text-brand-pink-600 transition-colors">{{ $product->name }}</p>
                                        <p class="text-sm text-brand-gray">{{ $product->category?->name ?? 'Uncategorized' }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-brand-ink tabular-nums">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
                                    <p class="text-xs text-brand-gray">{{ $product->created_at->diffForHumans() }}</p>
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="p-8 text-center">
                            <p class="text-brand-gray">Belum ada produk.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="space-y-8">

            <div>
                 <h4 class="text-xl font-bold font-display text-brand-ink flex items-center gap-2 mb-6">
                    <span class="w-2 h-8 bg-brand-pink rounded-full"></span>
                    Quick Actions
                </h4>
                <div class="grid grid-cols-1 gap-3">
                    <a href="{{ route('admin.products.create') }}" class="flex items-center gap-4 p-4 bg-brand-pink-600 text-white rounded-2xl hover:bg-brand-ink shadow-md hover:shadow-lg transition-all transform hover:-translate-y-1">
                        <div class="p-2 bg-white/20 rounded-xl"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg></div>
                        <span class="font-semibold">Add Product</span>
                    </a>
                    <a href="{{ route('admin.categories.create') }}" class="flex items-center gap-4 p-4 bg-white border border-brand-gray-light/40 text-brand-ink rounded-2xl hover:bg-gray-50 transition-colors">
                        <div class="p-2 bg-gray-100 rounded-xl"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg></div>
                        <span class="font-medium">New Category</span>
                    </a>
                </div>
            </div>

            <div class="bg-white border border-brand-gray-light/40 rounded-2xl p-6 shadow-sm">
                <div class="flex justify-between items-center mb-4">
                    <h5 class="font-bold text-brand-ink">Monthly Goal</h5>
                    <span class="text-xs font-semibold text-brand-ink bg-brand-cyan-soft px-2 py-1 rounded">On Track</span>
                </div>
                <div class="flex items-end gap-2 mb-2">
                    <span class="text-3xl font-extrabold font-display text-brand-ink tabular-nums">85%</span>
                    <span class="text-sm text-brand-gray mb-1">completed</span>
                </div>
                <div class="w-full bg-gray-100 rounded-full h-2.5">
                    <div class="bg-brand-ink h-2.5 rounded-full" style="width: 85%"></div>
                </div>
                <p class="text-xs text-brand-gray mt-3">Target: 100 sales this month</p>
            </div>

            <div class="bg-gray-50 border border-brand-gray-light/40 rounded-2xl p-6">
                <h5 class="font-bold text-brand-ink mb-4">Platform Status</h5>
                <div class="space-y-3">
                    <div class="flex items-center justify-between text-sm">
                        <span class="flex items-center gap-2 text-brand-gray">
                            <span class="w-2.5 h-2.5 bg-green-500 rounded-full animate-pulse"></span>
                            System Online
                        </span>
                        <span class="text-brand-ink font-semibold">100%</span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                         <span class="flex items-center gap-2 text-brand-gray">
                            <span class="w-2.5 h-2.5 bg-green-500 rounded-full"></span>
                            Database
                        </span>
                        <span class="text-brand-ink font-semibold">Healthy</span>
                    </div>
                </div>
            </div>

            @if(isset($lowStockProducts) && $lowStockProducts->count() > 0)
                <div class="bg-red-50 border border-red-100 rounded-2xl p-5">
                    <div class="flex items-center gap-3 mb-3 text-red-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        <h4 class="font-bold text-lg">Low Stock!</h4>
                    </div>
                    <ul class="space-y-2">
                        @foreach($lowStockProducts as $product)
                            <li class="flex justify-between items-center text-sm bg-white p-2 rounded-lg border border-red-100">
                                <span class="text-gray-700 truncate w-32">{{ $product->name }}</span>
                                <a href="{{ route('admin.products.edit', $product) }}" class="text-red-500 font-bold hover:underline text-xs">Restock</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

        </div>
    </div>
</div>
