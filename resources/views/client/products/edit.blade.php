@extends('layouts.client')

@section('title', 'Edit Product')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-wrap items-end justify-between gap-3">
    <div class="min-w-0">
        <a href="{{ route('client.products.index') }}" class="text-xs font-semibold text-muted hover:text-muted transition-colors flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Products
        </a>
        <h1 class="text-2xl font-bold text-ink">Edit Product: {{ $product->name }}</h1>
        <p class="text-sm text-muted">Modify product pricing, stock availability, category mapping, and variant configurations.</p>
    </div>
        <div class="flex gap-2">
            @if($product->status === 'active')
                <a href="{{ route('storefront.catalog.show', $product->slug) }}" target="_blank" class="px-4 py-2 border border-line bg-white text-ink text-sm font-semibold rounded-lg hover:bg-surface">View</a>
            @endif
            <form action="{{ route('client.products.duplicate', $product) }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 border border-line bg-white text-ink text-sm font-semibold rounded-lg hover:bg-surface">Duplicate</button>
            </form>
        </div>
    </div>

    <!-- Form Card -->
    <div class="bg-white border border-line rounded-2xl overflow-hidden p-6 sm:p-8">
        <form action="{{ route('client.products.update', $product) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 text-sm rounded-r-md">
                    <ul class="list-disc pl-4 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @include('client.products._fields', ['product' => $product])

            <!-- Submit Buttons -->
            <div class="pt-6 border-t border-line flex items-center justify-end gap-3">
                <a href="{{ route('client.products.index') }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

@endsection
