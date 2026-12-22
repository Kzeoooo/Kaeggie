@extends('layouts.app')

@section('content')
<div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
        <div>
            <h1 class="text-3xl font-extrabold font-display text-brand-ink">Product Catalog</h1>
            <p class="text-brand-gray text-sm mt-1">Manage all your store items here.</p>
        </div>
        <a href="{{ route('admin.products.create') }}" class="inline-flex items-center gap-2 bg-brand-pink-600 text-white px-6 py-3 rounded-2xl font-semibold hover:bg-brand-ink transition-all shadow-lg hover:shadow-xl transform hover:-translate-y-1">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add New Product
        </a>
    </div>

    @if(session('success'))
        <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl flex items-center gap-2 animate-fade-up">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            {{ session('success') }}
        </div>
    @endif

    @if(session('warning'))
        <div class="mb-6 bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-xl text-sm">
            {{ session('warning') }}
        </div>
    @endif

    <div class="bg-white p-4 rounded-2xl border border-brand-gray-light/40 shadow-sm mb-6">
        <form method="GET" class="flex flex-col md:flex-row gap-4">
            
            <div class="flex-1 relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-5 h-5 text-brand-gray" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search product name..." 
                       class="pl-10 w-full border-brand-gray-light/60 rounded-xl focus:ring-brand-pink focus:border-brand-pink py-2.5 bg-gray-50 focus:bg-white transition-colors">
            </div>

            <div class="w-full md:w-64">
                <select name="category_id" class="w-full border-brand-gray-light/60 rounded-xl focus:ring-brand-pink focus:border-brand-pink py-2.5 bg-gray-50 focus:bg-white transition-colors cursor-pointer">
                    <option value="">-- All Categories --</option>
                    @foreach($categories ?? [] as $cat)
                        <option value="{{ $cat->id }}" {{ (string)$cat->id === (string) request('category_id') ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2">
                <button class="px-6 py-2.5 bg-brand-pink-600 text-white font-semibold rounded-2xl hover:bg-brand-ink transition-colors shadow-sm">
                    Filter
                </button>
                @if(request('q') || request('category_id'))
                    <a href="{{ route('admin.products.index') }}" class="px-4 py-2.5 bg-gray-100 text-brand-ink font-semibold rounded-2xl hover:bg-gray-200 transition-colors flex items-center justify-center">
                        Clear
                    </a>
                @endif
            </div>
        </form>
    </div>

    <div class="bg-white border border-brand-gray-light/40 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-brand-gray-light/40 text-brand-ink uppercase text-xs tracking-wider">
                        <th class="px-6 py-4 font-bold">Product Info</th>
                        <th class="px-6 py-4 font-bold">Category</th>
                        <th class="px-6 py-4 font-bold text-right">Price Range</th>
                        <th class="px-6 py-4 font-bold text-center">Total Stock</th>
                        <th class="px-6 py-4 font-bold text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($products as $product)
                    <tr class="hover:bg-gray-50 transition-colors group">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-4">
                                <div class="w-16 h-16 rounded-xl overflow-hidden bg-gray-100 border border-gray-200 shrink-0 group-hover:border-brand-pink transition-colors">
                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" onerror="this.onerror=null;this.src='{{ asset('images/brand/logo-stacked-dark.png') }}';" class="w-full h-full object-cover">
                                </div>
                                <div>
                                    <div class="font-bold text-brand-ink text-lg">{{ $product->name }}</div>
                                    <div class="text-xs text-brand-gray">ID: #{{ $product->id }}</div>
                                </div>
                            </div>
                        </td>

                        <td class="px-6 py-4">
                            @if($product->category)
                                <span class="px-3 py-1 bg-brand-cyan-soft text-brand-ink text-xs font-semibold rounded-full border border-brand-cyan/30">
                                    {{ $product->category->name }}
                                </span>
                            @else
                                <span class="text-brand-gray text-sm italic">Uncategorized</span>
                            @endif
                        </td>

                        <td class="px-6 py-4 text-right">
                            @if($product->price_from !== $product->price_to)
                                <span class="font-bold text-brand-ink tabular-nums">Rp {{ number_format($product->price_from, 0, ',', '.') }} – Rp {{ number_format($product->price_to, 0, ',', '.') }}</span>
                            @else
                                <span class="font-bold text-brand-ink tabular-nums">Rp {{ number_format($product->price_from, 0, ',', '.') }}</span>
                            @endif
                        </td>

                        <td class="px-6 py-4 text-center">
                            <span class="font-semibold text-brand-ink tabular-nums">{{ $product->total_stock }}</span>
                        </td>

                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center gap-2">
                                <a href="{{ route('admin.products.edit', $product) }}" title="Edit" class="p-2 text-yellow-500 hover:bg-yellow-50 rounded-lg transition-colors">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </a>
                                <form action="{{ route('admin.products.destroy', $product) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete {{ $product->name }}?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" title="Delete" class="p-2 text-red-500 hover:bg-red-50 rounded-lg transition-colors">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                            <div class="flex flex-col items-center justify-center">
                                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                                </div>
                                <p class="text-lg font-medium">No products found.</p>
                                <p class="text-sm">Try adjusting your search or add a new product.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">
        {{ $products->links() }}
    </div>
</div>
@endsection