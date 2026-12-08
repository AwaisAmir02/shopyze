@extends('layouts.client')

@section('title', 'Add Page')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.pages.index') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-600 flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Pages
        </a>
        <h1 class="text-2xl font-bold text-slate-900">Add Page</h1>
    </div>

    <form action="{{ route('client.pages.store') }}" method="POST" class="bg-white border border-slate-100 rounded-2xl shadow-sm p-6 sm:p-8 space-y-6">
        @csrf
        @include('client.partials.form-errors')
        @include('client.pages._fields', ['page' => $page])

        <div class="space-y-2">
            <label for="content" class="block text-sm font-semibold text-slate-700">Content</label>
            @include('client.partials.rich-text-editor', ['name' => 'content', 'value' => old('content', '')])
            <p class="text-xs text-slate-400">You can add more sections (images, product carousels and more) after saving.</p>
        </div>

        <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('client.pages.index') }}" class="px-4 py-2 border border-slate-200 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-50">Cancel</a>
            <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm">Save Page</button>
        </div>
    </form>
</div>
@endsection
