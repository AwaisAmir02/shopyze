@props(['by', 'default' => '', 'first' => 'asc'])
{{--
    A table heading that sorts the list by $by (see ListsRecords::applySort).
    $default is the list's own order, $first the direction of the first click.
--}}
@php
    $current = is_string(request('sort')) && request('sort') !== '' ? request('sort') : $default;
    $direction = ltrim($current, '-') !== $by ? null : (str_starts_with($current, '-') ? 'desc' : 'asc');
    $next = $direction ? ($direction === 'asc' ? "-{$by}" : $by) : ($first === 'desc' ? "-{$by}" : $by);
@endphp
<th {{ $attributes->merge(['class' => 'px-6 py-4']) }} @if($direction) aria-sort="{{ $direction }}ending" @endif>
    <a href="{{ request()->fullUrlWithQuery(['sort' => $next, 'page' => null]) }}" class="inline-flex items-center gap-1 whitespace-nowrap hover:text-ink {{ $direction ? 'text-ink' : '' }}">
        {{ $slot }}<span aria-hidden="true">{{ $direction ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span>
    </a>
</th>
