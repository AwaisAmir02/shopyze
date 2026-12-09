{{-- One product image. Param: $field (client.partials.media-field params). --}}
<div data-image-row class="flex items-center gap-3">
    @include('client.partials.media-field', $field)
    <button type="button" data-image-main class="shrink-0 text-xs font-semibold text-slate-500 hover:text-indigo-600">Make main</button>
    <button type="button" data-image-remove class="shrink-0 text-xs font-semibold text-slate-500 hover:text-rose-600">Remove</button>
</div>
