{{--
    Settings of one block, loaded into the builder's right-hand panel. The
    form is built from the block's fields() and headings(); every change is
    saved to the draft by resources/js/builder/panel.js.
--}}
<div class="sticky top-0 z-10 bg-white border-b border-slate-100 px-4 py-3 space-y-2">
    <h2 class="text-sm font-bold text-slate-900">{{ $type?->label() ?? 'Unsupported block' }}</h2>
    <div class="flex items-center gap-1.5 text-xs font-semibold">
        @unless($type?->pinned())
            <button type="button" data-block-action="up" class="px-2 py-1 rounded border border-slate-200 hover:bg-slate-50 disabled:opacity-40" title="Move up" aria-label="Move up">↑</button>
            <button type="button" data-block-action="down" class="px-2 py-1 rounded border border-slate-200 hover:bg-slate-50 disabled:opacity-40" title="Move down" aria-label="Move down">↓</button>
        @endunless
        <button type="button" data-block-action="toggle" class="px-2 py-1 rounded border border-slate-200 hover:bg-slate-50">{{ $block['is_enabled'] ? 'Hide' : 'Show' }}</button>
        <button type="button" data-block-action="delete" class="ml-auto px-2 py-1 rounded text-rose-600 hover:bg-rose-50">Delete</button>
    </div>
</div>

@if($type)
    <form data-panel-form class="p-4 space-y-4" autocomplete="off" novalidate>
        @foreach($type->headings() as $heading)
            @include('client.builder.field', ['field' => ['name' => $heading, 'label' => ucfirst($heading), 'type' => 'text'], 'name' => $heading, 'value' => $block[$heading]])
        @endforeach
        {{-- Marks the config as sent even when it has no other fields. --}}
        <input type="hidden" name="config" value="">
        @forelse($type->fields() as $field)
            @include('client.builder.field', ['name' => "config[{$field['name']}]", 'value' => $block['config'][$field['name']] ?? null])
        @empty
            @if($block['type'] === 'seo_block')
                <p class="text-xs text-slate-500">Shows the text from <a href="{{ route('client.appearance.edit') }}" class="text-indigo-600 font-semibold hover:underline">Appearance → SEO Content</a>.</p>
            @endif
        @endforelse
    </form>
@else
    <p class="p-4 text-xs text-slate-500">This block type is no longer supported. It isn’t shown on your store, and you can safely delete it.</p>
@endif
