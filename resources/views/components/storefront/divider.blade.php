@props(['style' => 'line', 'size' => 'md'])

{{-- Space between sections, with or without a rule. The section list already spaces sections; this adds to it. --}}
@php($pad = ['sm' => 'py-2', 'md' => 'py-6', 'lg' => 'py-12'][$size] ?? 'py-6')
<div class="{{ $pad }}" data-section="divider" data-divider="{{ $style }}-{{ $size }}" aria-hidden="true">
    @if($style === 'line')
        <hr class="border-slate-200">
    @endif
</div>
