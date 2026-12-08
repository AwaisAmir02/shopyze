@extends('layouts.client')

@section('title', 'Media Library')

@section('content')
@php($me = auth('client')->user())
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Media Library</h1>
            <p class="text-sm text-slate-500">Images you can reuse across your homepage, pages, categories and products. JPG, PNG, GIF or WebP, up to {{ \App\Services\Media\MediaLibrary::MAX_KB / 1024 }} MB each.</p>
        </div>
        <form method="GET" action="{{ route('client.media.index') }}" class="flex gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search by file name" class="px-3 py-2 border border-slate-200 rounded-lg text-sm w-56">
            <button class="px-3 py-2 border border-slate-200 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">Search</button>
        </form>
    </div>

    <form action="{{ route('client.media.store') }}" method="POST" enctype="multipart/form-data" class="bg-white border border-dashed border-slate-300 rounded-2xl p-6 flex flex-wrap items-center gap-4">
        @csrf
        <input type="file" name="files[]" id="media-files" multiple required accept="image/jpeg,image/png,image/gif,image/webp" class="text-sm">
        <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm">Upload</button>
        @error('files')
            <div class="w-full text-xs text-rose-700 space-y-0.5">
                @foreach($errors->get('files') as $msg)
                    @foreach((array) $msg as $m)<p>{{ $m }}</p>@endforeach
                @endforeach
            </div>
        @enderror
    </form>

    @if($inUse = session('media_in_use'))
        <div class="p-4 rounded-xl border border-amber-200 bg-amber-50 text-sm text-amber-900 space-y-2">
            <p class="font-semibold">“{{ $inUse['name'] }}” is still in use:</p>
            <ul class="list-disc pl-5 text-xs">@foreach($inUse['uses'] as $use)<li>{{ $use }}</li>@endforeach</ul>
            <form action="{{ route('client.media.destroy', $inUse['id']) }}" method="POST" class="flex items-center gap-3">
                @csrf
                @method('DELETE')
                <input type="hidden" name="force" value="1">
                <button class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-lg">Delete anyway</button>
                <span class="text-xs">Those places will show a broken image until you choose another.</span>
            </form>
        </div>
    @endif

    @if($assets->isEmpty())
        <div class="bg-white border border-slate-100 rounded-2xl p-12 text-center text-sm text-slate-400">
            {{ $search !== '' ? 'No images match “' . $search . '”.' : 'No images yet. Upload some to get started.' }}
        </div>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-4" id="media-grid">
            @foreach($assets as $asset)
                <figure class="bg-white border border-slate-100 rounded-xl overflow-hidden shadow-sm flex flex-col" data-asset-id="{{ $asset->id }}">
                    <a href="{{ $asset->url }}" target="_blank" class="block aspect-square bg-slate-50">
                        <img src="{{ $asset->url }}" alt="{{ $asset->original_name }}" loading="lazy" class="w-full h-full object-contain">
                    </a>
                    <figcaption class="p-2.5 text-[11px] text-slate-500 space-y-0.5 flex-1">
                        <p class="font-semibold text-slate-800 truncate" title="{{ $asset->original_name }}">{{ $asset->original_name }}</p>
                        <p>{{ $asset->width && $asset->height ? $asset->width . '×' . $asset->height . ' · ' : '' }}{{ $asset->humanSize() }}</p>
                        <p class="truncate" title="{{ $asset->created_at }}">{{ $asset->uploaded_by_name ?? 'Unknown' }} · {{ $asset->created_at->diffForHumans() }}</p>
                    </figcaption>
                    <div class="px-2.5 pb-2.5 flex items-center justify-between gap-2">
                        <button type="button" class="text-[11px] font-semibold text-indigo-600 hover:underline" onclick="navigator.clipboard?.writeText(location.origin + @js($asset->url)); this.textContent='Copied'">Copy URL</button>
                        @if($me->hasRole('Owner') || $asset->uploaded_by === $me->id)
                            <form action="{{ route('client.media.destroy', $asset) }}" method="POST" onsubmit="return confirm('Delete “{{ addslashes($asset->original_name) }}”?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-[11px] font-semibold text-rose-600 hover:underline">Delete</button>
                            </form>
                        @endif
                    </div>
                </figure>
            @endforeach
        </div>
        {{ $assets->links() }}
    @endif
</div>
@endsection
