@extends('layouts.client')

@section('title', 'Add Page')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.pages.index') }}" class="text-xs font-semibold text-muted hover:text-muted flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Pages
        </a>
        <h1 class="text-2xl font-bold text-ink">Add Page</h1>
    </div>

    <form action="{{ route('client.pages.store') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-6">
        @csrf
        @include('client.partials.form-errors')
        @include('client.pages._fields', ['page' => $page])

        <div class="space-y-2">
            <label for="content" class="block text-sm font-semibold text-ink">Content</label>
            @include('client.partials.rich-text-editor', ['name' => 'content', 'value' => old('content', '')])
            <p class="text-xs text-muted">You can add more sections (images, product carousels and more) after saving.</p>
        </div>

        <div class="pt-6 border-t border-line flex items-center justify-end gap-3">
            <a href="{{ route('client.pages.index') }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Cancel</a>
            <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save Page</button>
        </div>
    </form>
</div>
@endsection
