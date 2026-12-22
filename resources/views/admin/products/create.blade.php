@extends('layouts.app')

@section('content')
<div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-2xl font-extrabold font-display text-brand-ink">Add New Product</h1>
            <p class="text-brand-gray text-sm mt-1">Create a new item for your store catalog.</p>
        </div>
        <a href="{{ route('admin.products.index') }}" class="text-sm font-semibold text-brand-pink-600 hover:text-brand-ink transition-colors flex items-center gap-1">
            &larr; Back to List
        </a>
    </div>

    <div class="bg-white rounded-3xl border border-brand-gray-light/40 shadow-sm p-8">
        <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('admin.products._form')
        </form>
    </div>
</div>
@endsection