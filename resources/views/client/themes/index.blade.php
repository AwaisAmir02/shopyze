@extends('layouts.client')

@section('title', 'Themes')

@section('content')
{{-- The theme cards and the full-screen preview (resources/js/themes.js). --}}
@foreach(collect($themes)->flatMap->fontUrls()->unique() as $url)
    <link href="{!! $url !!}" rel="stylesheet">
@endforeach
<div class="space-y-6">
    @if(session('info'))
        <p class="p-4 bg-amber-50 border-l-4 border-amber-500 rounded-md text-sm font-medium text-amber-800">{{ session('info') }}</p>
    @endif
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('client.appearance.edit') }}" class="text-xs font-semibold text-muted hover:text-ink">&larr; Store Appearance</a>
            <h1 class="text-2xl font-bold text-ink mt-1">Themes</h1>
            <p class="text-sm text-muted">Change the look of your whole store. Your products, pages and sections stay as they are, and the colors you use now come back if you return to this theme.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
        @foreach($themes as $key => $storeTheme)
            @php
                $isCurrent = $key === $current->key;
                $listing = $isCurrent ? null : $locked[$key] ?? null;
            @endphp
            <div data-theme-card="{{ $key }}" class="bg-white border rounded-2xl overflow-hidden flex flex-col {{ $isCurrent ? 'border-accent-deep ring-2 ring-accent-line' : 'border-line' }}">
                @include('client.themes.thumbnail')
                <div class="p-5 flex-1 flex flex-col gap-4">
                    <div class="flex-1">
                        <h2 class="font-bold text-ink flex items-center gap-2">
                            {{ $storeTheme->theme->name }}
                            @if($isCurrent)
                                <span class="px-2 py-0.5 rounded-full bg-accent-soft text-accent-text text-[11px] font-semibold">In use</span>
                            @endif
                        </h2>
                        <p class="text-sm text-muted mt-1">{{ $storeTheme->theme->description }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        {{-- Without JavaScript the link opens the homepage preview in a tab. --}}
                        <a href="{{ route('client.appearance.themes.preview', [$key, 'home']) }}" target="_blank" data-theme-preview="{{ $key }}" data-name="{{ $storeTheme->theme->name }}" @if($isCurrent || $listing) data-no-use @endif
                            class="flex-1 text-center px-4 py-2 text-sm font-semibold rounded-lg border border-line text-ink hover:bg-surface">Preview</a>
                        @if($listing)
                            <form action="{{ route('client.appearance.themes.buy', $key) }}" method="POST" class="flex-1" data-theme-buy="{{ $key }}">
                                @csrf
                                <button type="submit" class="w-full px-4 py-2 text-sm font-bold rounded-xl bg-ink hover:bg-ink-soft text-white">Buy for {{ $listing->formattedPrice() }}</button>
                            </form>
                        @elseif(! $isCurrent)
                            <form action="{{ route('client.appearance.themes.update', $key) }}" method="POST" class="flex-1" data-theme-form="{{ $key }}">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="w-full px-4 py-2 text-sm font-bold rounded-xl bg-accent hover:bg-accent-hover text-ink">Use this theme</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @include('client.partials.purchase-history', ['product' => 'Theme', 'names' => array_map(fn ($storeTheme) => $storeTheme->theme->name, $themes)])
</div>

<dialog id="theme-preview" aria-label="Theme preview" class="m-0 w-screen h-dvh max-w-none max-h-none bg-surface">
    <div class="h-full flex flex-col">
        <div class="shrink-0 bg-white border-b border-line px-4 py-2 flex flex-wrap items-center gap-x-4 gap-y-2">
            <p class="text-sm font-bold text-ink mr-auto"><span data-preview-name></span> <span class="font-medium text-muted">preview. Only you can see this.</span></p>
            <div class="flex rounded-lg border border-line overflow-hidden text-xs font-semibold" role="group" aria-label="Page">
                @foreach($pages as $page => $label)
                    <button type="button" data-preview-page="{{ $page }}" aria-pressed="false" class="px-3 py-1.5 aria-pressed:bg-ink aria-pressed:text-white">{{ $label }}</button>
                @endforeach
            </div>
            <div class="hidden lg:flex rounded-lg border border-line overflow-hidden text-xs font-semibold" role="group" aria-label="Preview size">
                <button type="button" data-preview-device="desktop" aria-pressed="true" class="px-3 py-1.5 aria-pressed:bg-ink aria-pressed:text-white">Desktop</button>
                <button type="button" data-preview-device="mobile" aria-pressed="false" class="px-3 py-1.5 aria-pressed:bg-ink aria-pressed:text-white">Mobile</button>
            </div>
            <button type="button" data-preview-close class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-line hover:bg-surface">Close</button>
            <button type="button" data-preview-use class="px-4 py-1.5 text-xs font-bold rounded-xl bg-accent hover:bg-accent-hover text-ink">Use this theme</button>
        </div>
        <div class="flex-1 min-h-0 flex justify-center">
            <iframe data-preview-frame title="Store preview" class="w-full h-full bg-white"></iframe>
        </div>
    </div>
</dialog>
@vite('resources/js/themes.js')
@endsection
