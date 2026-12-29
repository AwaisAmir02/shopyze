@extends('layouts.client')

@section('title', 'Edit Page')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-start justify-between gap-4">
        <div>
            <a href="{{ route('client.pages.index') }}" class="text-xs font-semibold text-muted hover:text-muted flex items-center gap-1.5 mb-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Back to Pages
            </a>
            <h1 class="text-2xl font-bold text-ink flex items-center gap-3">{{ $page->title }} @include('client.pages._status-badge', ['page' => $page])</h1>
        </div>
        <a href="{{ route('storefront.page', $page->slug) }}" target="_blank" class="shrink-0 mt-6 px-3 py-1.5 border border-line text-ink text-xs font-semibold rounded-lg hover:bg-surface">
            {{ $page->isPublished() ? 'View page' : 'Preview draft' }} ↗
        </a>
    </div>

    <form action="{{ route('client.pages.update', $page) }}" method="POST" class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-6">
        @csrf
        @method('PUT')
        @include('client.partials.form-errors')
        @include('client.pages._fields', ['page' => $page])
        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save Details</button>
        </div>
    </form>

    <div id="content" class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="p-6 flex items-center justify-between gap-4 border-b border-line">
            <div>
                <h2 class="text-base font-bold text-ink">Content</h2>
                <p class="text-xs text-muted">The page shows these sections in order. Drag rows or use the arrows; the order saves automatically.</p>
            </div>
            <div class="shrink-0 flex items-center gap-2">
                <a href="{{ route('client.builder.show', \App\Services\Builder\BuilderContext::forPage($page)->key) }}" class="inline-flex items-center px-3 py-2 bg-accent hover:bg-accent-hover text-ink text-xs font-bold rounded-xl">Open page builder</a>
                <a href="{{ route('client.appearance.sections.create', ['page' => $page->id]) }}" class="inline-flex items-center px-3 py-2 bg-ink hover:bg-ink-soft text-white text-xs font-bold rounded-xl">+ Add Section</a>
            </div>
        </div>

        <div class="divide-y divide-line" data-sortable data-reorder-url="{{ route('client.appearance.sections.reorder') }}" data-reorder-extra='@json(['page_id' => $page->id])'>
            @forelse($page->sections as $section)
                <div class="p-4 flex items-center gap-3 bg-white" draggable="true" data-id="{{ $section->id }}">
                    <span class="cursor-grab text-muted hover:text-muted shrink-0" title="Drag to reorder">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                    </span>
                    <div class="flex flex-col gap-0.5 shrink-0">
                        <button type="button" data-move="up" title="Move up" class="p-1 rounded border border-line text-muted hover:bg-surface disabled:opacity-30 disabled:cursor-not-allowed">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"></path></svg>
                        </button>
                        <button type="button" data-move="down" title="Move down" class="p-1 rounded border border-line text-muted hover:bg-surface disabled:opacity-30 disabled:cursor-not-allowed">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-bold text-accent-text bg-accent-soft border border-accent-line px-2 py-0.5 rounded">{{ app(\App\Services\Builder\BlockRegistry::class)->label($section->section_type) }}</span>
                            @unless($section->is_enabled)
                                <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-surface text-muted border border-line">Hidden</span>
                            @endunless
                        </div>
                        <p class="text-sm text-ink mt-1 truncate">
                            @if($section->title)
                                <span class="font-semibold">{{ $section->title }}</span>
                            @elseif($section->section_type === 'text_block')
                                {{ \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags(str_replace(['</div>', '</h2>', '</h1>', '</li>', '<br>'], ' ', $section->config['html'] ?? '')))), 90) ?: '(empty)' }}
                            @else
                                <span class="text-muted">(no title)</span>
                            @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('client.appearance.sections.edit', $section) }}" class="px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg">Edit</a>
                        <form action="{{ route('client.appearance.sections.destroy', $section) }}" method="POST" onsubmit="return confirm('Remove this section from the page?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg">Delete</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-10 text-center text-sm text-muted">This page has no content yet. Add a section to start.</div>
            @endforelse
        </div>
    </div>

    @unless($page->is_system)
        <form action="{{ route('client.pages.destroy', $page) }}" method="POST" class="text-right" onsubmit="return confirm('Delete this page and all its sections? This can’t be undone.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Delete this page</button>
        </form>
    @endunless
</div>
@endsection
