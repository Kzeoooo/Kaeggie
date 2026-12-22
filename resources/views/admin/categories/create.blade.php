@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    
    <div class="text-center mb-8">
        <h1 class="text-3xl font-extrabold font-display text-brand-ink">Create New Category</h1>
        <p class="text-brand-gray mt-1">Add a new group for your products.</p>
    </div>

    <div class="bg-white rounded-3xl border border-brand-gray-light/40 shadow-lg p-8 relative overflow-hidden">
        <div class="absolute top-0 right-0 -mt-10 -mr-10 w-32 h-32 bg-brand-pink/10 rounded-full blur-2xl"></div>

        <form action="{{ route('admin.categories.store') }}" method="POST" class="space-y-6 relative z-10">
            @csrf
            
            <div>
                <label class="block text-sm font-semibold text-brand-ink mb-2">Category Name</label>
                <input type="text" name="name" value="{{ old('name') }}" 
                       class="w-full border-brand-gray-light/60 rounded-xl focus:ring-brand-pink focus:border-brand-pink py-3 px-4 bg-gray-50 focus:bg-white transition-colors placeholder-brand-gray"
                       placeholder="e.g. Summer Collection">
                @error('name')<p class="text-red-500 text-sm mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-brand-ink mb-2">Slug (Optional)</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-brand-gray text-sm font-mono">/</span>
                    <input type="text" name="slug" value="{{ old('slug') }}" 
                           class="w-full pl-6 border-brand-gray-light/60 rounded-xl focus:ring-brand-pink focus:border-brand-pink py-3 px-4 bg-gray-50 focus:bg-white transition-colors placeholder-brand-gray"
                           placeholder="summer-collection">
                </div>
                <p class="text-xs text-brand-gray mt-1">Leave empty to auto-generate from name.</p>
                @error('slug')<p class="text-red-500 text-sm mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="pt-4 flex items-center gap-4">
                <a href="{{ route('admin.categories.index') }}" class="flex-1 py-3 text-center rounded-2xl border border-brand-gray-light/60 text-brand-gray hover:bg-gray-50 transition-colors font-semibold">
                    Cancel
                </a>
                <button type="submit" class="flex-1 py-3 rounded-2xl bg-brand-pink-600 text-white hover:bg-brand-ink hover:shadow-lg transition-all transform hover:-translate-y-1 font-semibold">
                    Save Category
                </button>
            </div>
        </form>
    </div>
</div>
@endsection