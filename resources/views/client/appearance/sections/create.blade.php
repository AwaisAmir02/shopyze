@extends('layouts.client')

@section('title', $page ? 'Add Page Section' : 'Add Homepage Section')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ $page ? route('client.pages.edit', $page) . '#content' : route('client.appearance.sections.index') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-600 transition-colors flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            {{ $page ? 'Back to page: ' . $page->title : 'Back to Sections' }}
        </a>
        <h1 class="text-2xl font-bold text-slate-900">{{ $page ? 'Add Section to “' . $page->title . '”' : 'Add Homepage Section' }}</h1>
        <p class="text-sm text-slate-500">Choose a section type and configure its content.</p>
    </div>

    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden p-6 sm:p-8">
        <form action="{{ route('client.appearance.sections.store') }}" method="POST" class="space-y-6">
            @csrf
            @if($page)
                <input type="hidden" name="page_id" value="{{ $page->id }}">
            @endif

            @if ($errors->any())
                <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 text-sm rounded-r-md">
                    <ul class="list-disc pl-4 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @include('client.appearance.sections._form', ['section' => new \App\Models\StorefrontSection()])

            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ $page ? route('client.pages.edit', $page) . '#content' : route('client.appearance.sections.index') }}" class="px-4 py-2 border border-slate-200 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-50 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                    Add Section
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
