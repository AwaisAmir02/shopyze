{{--
    Settings of one block, loaded into the builder's right-hand panel. The
    form is built from the block's fields() and headings(); every change is
    saved to the draft by resources/js/builder/panel.js.
--}}
<div class="sticky top-0 z-10 bg-white border-b border-line px-4 py-3 space-y-2">
    <h2 class="text-sm font-bold text-ink">{{ $type?->label() ?? 'Unsupported block' }}</h2>
    <div class="flex items-center gap-1.5 text-xs font-semibold">
        @unless($type?->pinned())
            <button type="button" data-block-action="up" class="px-2 py-1 rounded border border-line hover:bg-surface disabled:opacity-40" title="Move up" aria-label="Move up">↑</button>
            <button type="button" data-block-action="down" class="px-2 py-1 rounded border border-line hover:bg-surface disabled:opacity-40" title="Move down" aria-label="Move down">↓</button>
        @endunless
        @unless($type?->essential())
        <button type="button" data-block-action="toggle" class="px-2 py-1 rounded border border-line hover:bg-surface">{{ $block['is_enabled'] ? 'Hide' : 'Show' }}</button>
        @endunless
        @if($type && ! $type->single())
            <button type="button" data-block-action="duplicate" class="px-2 py-1 rounded border border-line hover:bg-surface">Duplicate</button>
        @endif
        @unless($type?->essential())
        <button type="button" data-block-action="delete" class="ml-auto px-2 py-1 rounded text-rose-600 hover:bg-rose-50">Delete</button>
        @endunless
    </div>
</div>

@if($type)
    @php($styleFields = \App\Services\Builder\BlockStyle::fields($type))
    <div class="grid grid-cols-2 border-b border-line text-xs font-semibold text-muted" role="tablist">
        @foreach(['content' => 'Content', 'style' => 'Style'] as $tab => $label)
            <button type="button" role="tab" data-tab="{{ $tab }}" aria-selected="{{ $tab === 'content' ? 'true' : 'false' }}" class="py-2.5 aria-selected:text-accent-text aria-selected:border-b-2 aria-selected:border-accent-deep">{{ $label }}</button>
        @endforeach
    </div>
    <form data-panel-form autocomplete="off" novalidate>
        <div data-tab-panel="content" class="p-4 space-y-4">
        @foreach($type->headings() as $heading)
            @include('client.builder.field', ['field' => ['name' => $heading, 'label' => ucfirst($heading), 'type' => 'text'], 'name' => $heading, 'value' => $block[$heading]])
        @endforeach
        {{-- Marks the config as sent even when it has no other fields. --}}
        <input type="hidden" name="config" value="">
        @forelse($type->fields() as $field)
            @include('client.builder.field', ['name' => "config[{$field['name']}]", 'value' => $block['config'][$field['name']] ?? null])
        @empty
            @if($block['type'] === 'seo_block')
                <p class="text-xs text-muted">Shows the text from <a href="{{ route('client.appearance.edit') }}" class="text-accent-text font-semibold hover:underline">Appearance → SEO Content</a>.</p>
            @endif
        @endforelse
        </div>
        <div data-tab-panel="style" class="hidden p-4 space-y-4">
            <p class="text-xs text-muted">Optional, for this block only. Anything left empty keeps your store’s normal look.</p>
            @foreach(collect($styleFields)->groupBy('group') as $group => $fields)
            <h3 class="{{ $loop->first ? '' : 'border-t border-line pt-4' }} text-xs font-bold text-ink">{{ $group }}</h3>
            @foreach($fields as $field)
                @include('client.builder.field', ['name' => "style[{$field['name']}]", 'value' => $block['style'][$field['name']] ?? null])
            @endforeach
            @endforeach
        </div>
    </form>
@else
    <p class="p-4 text-xs text-muted">This block type is no longer supported. It isn’t shown on your store, and you can safely delete it.</p>
@endif
