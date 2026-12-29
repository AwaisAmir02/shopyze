@props(['action', 'id' => 'bulk'])
{{--
    The bar of actions for the ticked rows of a list; resources/js/bulk-select.js
    shows it while something is ticked. The slot holds the buttons. The list has
    a checkbox [data-bulk-all] and one [data-bulk-item] name="ids[]" form="{id}" per row.
--}}
<form id="{{ $id }}" action="{{ $action }}" method="POST" data-bulk-bar hidden
    class="sticky top-0 z-10 bg-ink text-white rounded-2xl px-5 py-3 flex flex-wrap items-center gap-3 text-sm">
    @csrf
    <span class="font-semibold mr-auto" role="status"><span data-bulk-count>0</span> selected</span>
    {{ $slot }}
</form>
