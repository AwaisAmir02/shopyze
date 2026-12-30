@props(['title' => null, 'subtitle' => null])

{{-- The title and subtitle of a block; nothing without them. --}}
@if($title || $subtitle)
<div>
    @if($title)<h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">{{ $title }}</h2>@endif
    @if($subtitle)<p class="text-sm text-slate-500 font-medium mt-1">{{ $subtitle }}</p>@endif
</div>
@endif
