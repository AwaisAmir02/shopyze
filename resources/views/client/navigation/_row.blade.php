{{--
    One menu item in the builder. Expects $item, $parents (top-level items)
    and $isChild. A top-level row contains its own sortable list of dropdown
    items; sortable-list.js only moves direct children of a list, so the two
    levels reorder independently.
--}}
@php
    $missing = $item->targetMissing();
    $hidden = ! $missing && (
        ($item->type === 'page' && ! $item->page->isPublished()) ||
        ($item->type === 'product' && $item->product->status !== 'active') ||
        ($item->type === 'blog_post' && ! $item->post->isPublished())
    );
    $typeLabel = \App\Models\MenuItem::TYPES[$item->type] ?? $item->type;
@endphp
<div class="bg-white {{ $isChild ? 'pl-10 border-t border-slate-50' : '' }}" draggable="true" data-id="{{ $item->id }}">
    <div class="p-3 flex items-center gap-3">
        <span class="cursor-grab text-slate-300 hover:text-slate-500 shrink-0" title="Drag to reorder">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
        </span>
        <div class="flex flex-col gap-0.5 shrink-0">
            <button type="button" data-move="up" title="Move up" class="p-1 rounded border border-slate-200 text-slate-500 hover:bg-slate-50 disabled:opacity-30 disabled:cursor-not-allowed">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"></path></svg>
            </button>
            <button type="button" data-move="down" title="Move down" class="p-1 rounded border border-slate-200 text-slate-500 hover:bg-slate-50 disabled:opacity-30 disabled:cursor-not-allowed">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
            </button>
        </div>

        <div class="flex-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-semibold text-sm text-slate-900 truncate">{{ $item->displayLabel() }}</span>
                <span class="text-[10px] font-bold text-indigo-600 bg-indigo-50 border border-indigo-100 px-1.5 py-0.5 rounded uppercase tracking-wider">{{ $typeLabel }}</span>
                @if($missing)
                    <span class="text-[10px] font-bold text-rose-700 bg-rose-50 border border-rose-100 px-1.5 py-0.5 rounded">Linked {{ strtolower($typeLabel) }} was deleted · hidden on store</span>
                @elseif($hidden)
                    <span class="text-[10px] font-bold text-amber-700 bg-amber-50 border border-amber-100 px-1.5 py-0.5 rounded">{{ ['page' => 'Draft page', 'product' => 'Inactive product', 'blog_post' => 'Draft post'][$item->type] ?? 'Hidden' }} · hidden on store</span>
                @endif
            </div>
            <p class="text-xs text-slate-400 truncate">
                @switch($item->type)
                    @case('page') {{ $item->page ? '/pages/' . $item->page->slug : '—' }} @break
                    @case('category') {{ $item->category ? 'Category: ' . $item->category->name : '—' }} @break
                    @case('product') {{ $item->product ? 'Product: ' . $item->product->name : '—' }} @break
                    @case('blog_post') {{ $item->post ? '/blog/' . $item->post->slug : '—' }} @break
                    @default {{ $item->url }}
                @endswitch
                @if($item->label && $item->targetName() && $item->label !== $item->targetName())
                    · shown as “{{ $item->label }}”
                @endif
            </p>
        </div>

        <form action="{{ route('client.navigation.move', $item) }}" method="POST" class="shrink-0">
            @csrf
            @method('PATCH')
            <label class="sr-only" for="nest-{{ $item->id }}">Position of {{ $item->displayLabel() }}</label>
            <select id="nest-{{ $item->id }}" name="parent_id" onchange="this.form.submit()" class="text-xs border border-slate-200 rounded-lg px-2 py-1.5 bg-white max-w-[11rem]"
                @disabled(! $isChild && $item->children->isNotEmpty()) title="{{ ! $isChild && $item->children->isNotEmpty() ? 'Has its own dropdown, so it stays top-level' : 'Top level or inside a dropdown' }}">
                <option value="" @selected(! $item->parent_id)>Top level</option>
                @foreach($parents as $p)
                    @continue($p->id === $item->id)
                    <option value="{{ $p->id }}" @selected($item->parent_id === $p->id)>In “{{ \Illuminate\Support\Str::limit($p->displayLabel(), 22) }}”</option>
                @endforeach
            </select>
        </form>

        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('client.navigation.edit', $item) }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">Edit</a>
            <form action="{{ route('client.navigation.destroy', $item) }}" method="POST"
                  onsubmit="return confirm(@js($item->children->isNotEmpty() ? 'Remove “' . $item->displayLabel() . '” and the ' . $item->children->count() . ' item(s) in its dropdown?' : 'Remove “' . $item->displayLabel() . '” from the menu?'))">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg">Remove</button>
            </form>
        </div>
    </div>

    @if(! $isChild && $item->children->isNotEmpty())
        <div class="pb-2" data-sortable data-reorder-url="{{ route('client.navigation.reorder') }}" data-reorder-extra='@json(['parent_id' => $item->id])'>
            @foreach($item->children as $child)
                @include('client.navigation._row', ['item' => $child, 'isChild' => true])
            @endforeach
        </div>
    @endif
</div>
