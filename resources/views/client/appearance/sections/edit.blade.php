@extends('layouts.client')

@section('title', 'Edit Section')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ $page ? route('client.pages.edit', $page) . '#content' : route('client.appearance.sections.index') }}" class="text-xs font-semibold text-muted hover:text-muted transition-colors flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            {{ $page ? 'Back to page: ' . $page->title : 'Back to Sections' }}
        </a>
        <h1 class="text-2xl font-bold text-ink">Edit Section: {{ $section->title ?: str_replace('_', ' ', ucfirst($section->section_type)) }}</h1>
    </div>

    <div class="bg-white border border-line rounded-2xl overflow-hidden p-6 sm:p-8">
        <form action="{{ route('client.appearance.sections.update', $section) }}" method="POST" class="space-y-6">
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

            @include('client.appearance.sections._form')

            <div class="pt-6 border-t border-line flex items-center justify-end gap-3">
                <a href="{{ $page ? route('client.pages.edit', $page) . '#content' : route('client.appearance.sections.index') }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface transition-colors">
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
