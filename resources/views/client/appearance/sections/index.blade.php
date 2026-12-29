@extends('layouts.client')

@section('title', 'Homepage Sections')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-ink">Homepage Sections</h1>
            <p class="text-sm text-muted">Control what appears on your storefront homepage, and in what order. Drag rows or use the arrows; the order saves automatically.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @foreach(\App\Services\Builder\BuilderContext::REGIONS as $region => $label)
                <a href="{{ route('client.builder.show', $region) }}" class="px-4 py-2 border border-line bg-white text-ink text-sm font-semibold rounded-lg hover:bg-surface">{{ $label }}</a>
            @endforeach
            <a href="{{ route('client.builder.show', \App\Services\Builder\BuilderContext::HOME) }}" class="inline-flex items-center justify-center px-4 py-2 bg-ink hover:bg-ink-soft text-white text-sm font-bold rounded-xl transition-colors">Open page builder</a>
            <a href="{{ route('client.appearance.sections.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
                <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Add Section
            </a>
        </div>
    </div>

    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="divide-y divide-line" data-sortable data-reorder-url="{{ route('client.appearance.sections.reorder') }}">
            @forelse($sections as $section)
                <div class="p-5 flex flex-wrap sm:flex-nowrap items-center gap-4 bg-white" data-id="{{ $section->id }}" draggable="true">
                    <div class="flex flex-col gap-1 shrink-0">
                        <button type="button" data-move="up" title="Move up" class="p-1.5 rounded-lg border border-line text-muted hover:bg-surface disabled:opacity-30 disabled:cursor-not-allowed">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"></path></svg>
                        </button>
                        <button type="button" data-move="down" title="Move down" class="p-1.5 rounded-lg border border-line text-muted hover:bg-surface disabled:opacity-30 disabled:cursor-not-allowed">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-bold text-accent-text bg-accent-soft border border-accent-line px-2 py-0.5 rounded">{{ str_replace('_', ' ', ucfirst($section->section_type)) }}</span>
                            @if($section->is_enabled)
                                <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Enabled</span>
                            @else
                                <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-surface text-muted border border-line">Disabled</span>
                            @endif
                        </div>
                        <p class="font-semibold text-ink mt-1">{{ $section->title ?: '(no title)' }}</p>
                        @if($section->subtitle)
                            <p class="text-xs text-muted">{{ $section->subtitle }}</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('client.appearance.sections.edit', $section) }}" class="inline-flex px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">
                            Edit
                        </a>
                        <form action="{{ route('client.appearance.sections.destroy', $section) }}" method="POST" onsubmit="return confirm('Remove this section from your homepage?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg transition-colors">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-12 text-center text-muted">No homepage sections yet. Add one to start building your storefront.</div>
            @endforelse
        </div>
    </div>
</div>

@endsection
