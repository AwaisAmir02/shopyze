{{--
    The page builder: block palette, live canvas (an iframe of the draft as a
    storefront page) and the selected block's settings. Behaviour is in
    resources/js/builder. On small screens one of the three shows at a time.
--}}
@php
    $baseUrl = route('client.builder.show', $context->key);
    $backUrl = match (true) {
        $context->page !== null => route('client.pages.edit', $context->page),
        $context->region !== null => route('client.appearance.edit') . '#' . $context->region,
        default => route('client.appearance.sections.index'),
    };
    $viewUrl = $context->page ? route('storefront.page', $context->page->slug) : route('storefront.catalog.index');
@endphp
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>Page builder: {{ $context->name() }} - {{ app('tenant')->name }}</title>
    @vite(['resources/css/portal.css', 'resources/js/app.js', 'resources/js/editor.js', 'resources/js/builder/index.js'])
</head>
<body class="h-full overflow-hidden bg-surface text-ink font-sans">
<div id="builder" class="h-full flex flex-col" data-context="{{ $context->key }}" data-base-url="{{ $baseUrl }}" data-state="{{ json_encode($state) }}" data-view="canvas" @if($select) data-select="{{ $select }}" @endif>
    <header class="shrink-0 bg-white border-b border-line px-4 py-2 flex flex-wrap items-center gap-x-4 gap-y-2">
        <a href="{{ $backUrl }}" class="text-xs font-semibold text-muted hover:text-ink">&larr; Back</a>
        <h1 class="text-sm font-bold text-ink truncate max-w-48">{{ $context->name() }}</h1>
        <nav aria-label="Other parts of the store" class="flex gap-3 text-xs font-semibold">
            @foreach(['home' => 'Homepage'] + \App\Services\Builder\BuilderContext::REGIONS as $key => $label)
                @unless($key === $context->key)<a href="{{ route('client.builder.show', $key) }}" class="text-accent-text hover:text-ink">{{ $label }}</a>@endunless
            @endforeach
        </nav>
        <p data-status role="status" class="text-xs text-muted mr-auto"></p>

        <div class="flex gap-1" role="group" aria-label="History">
            @foreach(['undo' => ['Undo', 'M9 14L4 9l5-5M4 9h10a6 6 0 010 12h-3', 'Ctrl+Z'], 'redo' => ['Redo', 'M15 14l5-5-5-5M20 9H10a6 6 0 000 12h3', 'Ctrl+Shift+Z']] as $step => [$label, $icon, $keys])
                <button type="button" data-step="{{ $step }}" title="{{ $label }} ({{ $keys }})" aria-label="{{ $label }}" class="p-1.5 rounded-lg border border-line text-ink hover:bg-surface disabled:opacity-40 disabled:cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                </button>
            @endforeach
        </div>
        <div class="hidden lg:flex rounded-lg border border-line overflow-hidden text-xs font-semibold" role="group" aria-label="Preview size">
            <button type="button" data-device="desktop" aria-pressed="true" class="px-3 py-1.5 aria-pressed:bg-ink aria-pressed:text-white">Desktop</button>
            <button type="button" data-device="mobile" aria-pressed="false" class="px-3 py-1.5 aria-pressed:bg-ink aria-pressed:text-white">Mobile</button>
        </div>
        <a href="{{ $viewUrl }}" target="_blank" class="text-xs font-semibold text-muted hover:text-ink">View live ↗</a>
        <button type="button" data-action="undo-publish" class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-line hover:bg-surface disabled:opacity-40 disabled:cursor-not-allowed">Undo last publish</button>
        <button type="button" data-action="discard" class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-line hover:bg-surface disabled:opacity-40 disabled:cursor-not-allowed">Discard changes</button>
        <button type="button" data-action="publish" class="px-4 py-1.5 text-xs font-bold rounded-xl bg-accent hover:bg-accent-hover text-ink disabled:opacity-40 disabled:cursor-not-allowed">Publish</button>
    </header>

    <div data-alert role="alert" class="hidden shrink-0 px-4 py-2 text-xs font-medium bg-rose-50 text-rose-800 border-b border-rose-200 whitespace-pre-line"></div>
    <div data-live-changed class="hidden shrink-0 px-4 py-2 text-xs font-medium bg-amber-50 text-amber-800 border-b border-amber-200">
        This page was edited outside the builder after you started this draft. Publishing replaces those edits; discard your changes to start from them instead.
    </div>

    <div class="lg:hidden shrink-0 grid grid-cols-3 bg-white border-b border-line text-xs font-semibold">
        @foreach(['blocks' => 'Blocks', 'canvas' => 'Page', 'panel' => 'Settings'] as $view => $label)
            <button type="button" data-show-view="{{ $view }}" class="py-2.5 aria-pressed:text-accent-text aria-pressed:border-b-2 aria-pressed:border-accent-deep" aria-pressed="{{ $view === 'canvas' ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
    </div>

    <div class="flex-1 min-h-0 flex">
        <aside data-pane="blocks" class="hidden lg:block w-full lg:w-56 shrink-0 bg-white border-r border-line overflow-y-auto p-4">
            <h2 class="text-xs font-bold text-muted">{{ $context->region ? "In the {$context->region}" : 'On this page' }}</h2>
            <p class="text-xs text-muted mt-1 mb-2">Click a section to edit it, drag it to move it.</p>
            <div data-outline-list class="-mx-1 mb-4 pb-4 border-b border-line space-y-0.5"></div>
            <h2 class="text-xs font-bold text-muted">Blocks</h2>
            <p class="text-xs text-muted mt-1 mb-3">Drag onto the page, or click to add.</p>
            <div class="grid grid-cols-2 gap-2">
                @foreach($blocks as $type => $block)
                    @foreach($block->presets() as $preset => $option)
                        <button type="button" draggable="true" data-add-block="{{ $type }}" data-preset="{{ $preset }}" @if($block->pinned()) data-pinned @endif @if($block->single()) data-single @endif
                            class="flex flex-col items-center gap-1.5 p-2.5 rounded-lg border border-line bg-white hover:border-accent-deep hover:bg-accent-soft text-[11px] font-semibold text-muted text-center leading-tight cursor-grab disabled:opacity-40 disabled:cursor-not-allowed">
                            <svg class="w-5 h-5 text-muted" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $block->icon() }}"/></svg>
                            {{ $option['label'] }}
                        </button>
                    @endforeach
                @endforeach
            </div>
        </aside>

        <main data-pane="canvas" class="flex-1 min-w-0 flex justify-center lg:p-4">
            <iframe data-canvas src="{{ route('client.builder.canvas', $context->key) }}" title="Page preview" class="h-full w-full bg-white lg:rounded-lg lg:shadow-sm transition-[max-width]"></iframe>
        </main>

        <aside data-pane="panel" class="hidden lg:block w-full lg:w-88 shrink-0 bg-white border-l border-line overflow-y-auto">
            <div data-panel></div>
            <p data-panel-empty class="p-6 text-sm text-muted text-center">Click a block on the page to edit it.</p>
        </aside>
    </div>
</div>
@include('client.partials.media-picker')
</body>
</html>
