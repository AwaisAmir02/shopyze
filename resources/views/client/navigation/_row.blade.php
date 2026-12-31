{{--
    One menu item in the builder. Expects $item, $menu, $isChild and $parents
    (NavigationController::parentChoices). A row contains its own sortable list
    of the items below it; sortable-list.js only moves direct children of a
    list, so each level reorders independently.
--}}
@php
    $missing = $item->targetMissing();
    $hidden = ! $missing && (
        ($item->type === 'page' && ! $item->page->isPublished()) ||
        ($item->type === 'product' && $item->product->status !== 'active') ||
        ($item->type === 'blog_post' && ! $item->post->isPublished())
    );
    $typeLabel = \App\Models\MenuItem::TYPES[$item->type] ?? $item->type;
    $below = $item->countBelow();
@endphp
<div class="bg-white {{ $isChild ? 'pl-6 sm:pl-10 border-t border-line' : '' }}" draggable="true" data-id="{{ $item->id }}">
    <div class="p-3 flex items-center gap-3">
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
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-semibold text-sm text-ink truncate">{{ $item->displayLabel() }}</span>
                <span class="text-[10px] font-bold text-accent-text bg-accent-soft border border-accent-line px-1.5 py-0.5 rounded">{{ $typeLabel }}</span>
                @if($item->show_subcategories && ! $missing)
                    @php($subcategories = $categories->firstWhere('id', $item->category_id)?->children_count ?? 0)
                    <span class="text-[10px] font-bold text-emerald-800 bg-emerald-50 border border-emerald-100 px-1.5 py-0.5 rounded">{{ $subcategories ? "+ {$subcategories} " . Str::plural('subcategory', $subcategories) : 'No subcategories yet' }}</span>
                @endif
                @if($missing)
                    <span class="text-[10px] font-bold text-rose-700 bg-rose-50 border border-rose-100 px-1.5 py-0.5 rounded">Linked {{ strtolower($typeLabel) }} was deleted · hidden on store</span>
                @elseif($hidden)
                    <span class="text-[10px] font-bold text-amber-700 bg-amber-50 border border-amber-100 px-1.5 py-0.5 rounded">{{ ['page' => 'Draft page', 'product' => 'Inactive product', 'blog_post' => 'Draft post'][$item->type] ?? 'Hidden' }} · hidden on store</span>
                @endif
            </div>
            <p class="text-xs text-muted truncate">
                @switch($item->type)
                    @case('page') {{ $item->page ? '/pages/' . $item->page->slug : '—' }} @break
                    @case('category') {{ $item->category ? 'Category: ' . $item->category->name : '—' }} @break
                    @case('product') {{ $item->product ? 'Product: ' . $item->product->name : '—' }} @break
                    @case('blog_post') {{ $item->post ? '/blog/' . $item->post->slug : '—' }} @break
                    @case('heading') {{ $below ? 'Title of the items below' : 'Hidden until you put an item under it' }} @break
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
            <select id="nest-{{ $item->id }}" name="parent_id" onchange="this.form.submit()" class="text-xs border border-field rounded-lg px-2 py-1.5 bg-white max-w-[11rem]" title="Top level, or under another item">
                <option value="" @selected(! $item->parent_id)>Top level</option>
                @foreach(\App\Http\Controllers\Client\NavigationController::choicesFor($parents, $item) as $p)
                    <option value="{{ $p['id'] }}" @selected($item->parent_id === $p['id'])>Under “{{ \Illuminate\Support\Str::limit($p['label'], 40) }}”</option>
                @endforeach
            </select>
        </form>

        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('client.navigation.edit', $item) }}" class="px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg">Edit</a>
            <form action="{{ route('client.navigation.destroy', $item) }}" method="POST"
                  onsubmit="return confirm(@js($below ? 'Remove “' . $item->displayLabel() . '” and the ' . $below . ' item(s) below it?' : 'Remove “' . $item->displayLabel() . '” from the menu?'))">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg">Remove</button>
            </form>
        </div>
    </div>

    @if($item->children->isNotEmpty())
        <div class="pb-2" data-sortable data-reorder-url="{{ route('client.navigation.reorder') }}" data-reorder-extra='@json(['menu' => $menu->location, 'parent_id' => $item->id])'>
            @foreach($item->children as $child)
                @include('client.navigation._row', ['item' => $child, 'isChild' => true])
            @endforeach
        </div>
    @endif
</div>
