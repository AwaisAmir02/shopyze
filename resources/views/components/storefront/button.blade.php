@props(['label', 'url', 'look' => 'solid'])

{{-- One button in the store's button colors. Its position follows the block's alignment (text-align). --}}
<div data-section="button">
    <a href="{{ $url }}" class="inline-flex items-center px-6 py-3 text-sm font-bold rounded-xl hover:opacity-90 transition-opacity border-2"
        style="border-color: var(--brand-button); {{ $look === 'outline' ? 'color: var(--brand-button);' : 'background-color: var(--brand-button); color: var(--brand-button-text);' }}">{{ $label }}</a>
</div>
