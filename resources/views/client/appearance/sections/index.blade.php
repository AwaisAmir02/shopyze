@extends('layouts.client')

@section('title', 'Homepage Sections')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Homepage Sections</h1>
            <p class="text-sm text-slate-500">Control what appears on your storefront homepage, and in what order.</p>
        </div>
        <a href="{{ route('client.appearance.sections.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
            <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add Section
        </a>
    </div>

    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="divide-y divide-slate-100">
            @forelse($sections as $section)
                <div class="p-5 flex items-center gap-4">
                    <div class="flex flex-col gap-1 shrink-0">
                        <button type="button" onclick="moveSection({{ $section->id }}, 'up')" class="p-1.5 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 disabled:opacity-30 disabled:cursor-not-allowed" {{ $loop->first ? 'disabled' : '' }}>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"></path></svg>
                        </button>
                        <button type="button" onclick="moveSection({{ $section->id }}, 'down')" class="p-1.5 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 disabled:opacity-30 disabled:cursor-not-allowed" {{ $loop->last ? 'disabled' : '' }}>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-bold text-indigo-600 bg-indigo-50 border border-indigo-100 px-2 py-0.5 rounded uppercase tracking-wider">{{ str_replace('_', ' ', $section->section_type) }}</span>
                            @if($section->is_enabled)
                                <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Enabled</span>
                            @else
                                <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-slate-100 text-slate-500 border border-slate-200">Disabled</span>
                            @endif
                        </div>
                        <p class="font-semibold text-slate-900 mt-1">{{ $section->title ?: '(no title)' }}</p>
                        @if($section->subtitle)
                            <p class="text-xs text-slate-400">{{ $section->subtitle }}</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('client.appearance.sections.edit', $section) }}" class="inline-flex px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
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
                <div class="p-12 text-center text-slate-400">No homepage sections yet. Add one to start building your storefront.</div>
            @endforelse
        </div>
    </div>
</div>

<form id="reorder-form" action="{{ route('client.appearance.sections.reorder') }}" method="POST" class="hidden">
    @csrf
    <div id="reorder-inputs"></div>
</form>

<script>
    const sectionOrder = @json($sections->pluck('id'));

    function moveSection(id, direction) {
        const idx = sectionOrder.indexOf(id);
        const swapWith = direction === 'up' ? idx - 1 : idx + 1;
        if (swapWith < 0 || swapWith >= sectionOrder.length) return;

        [sectionOrder[idx], sectionOrder[swapWith]] = [sectionOrder[swapWith], sectionOrder[idx]];

        const container = document.getElementById('reorder-inputs');
        container.innerHTML = '';
        sectionOrder.forEach(sectionId => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'order[]';
            input.value = sectionId;
            container.appendChild(input);
        });

        document.getElementById('reorder-form').submit();
    }
</script>
@endsection
