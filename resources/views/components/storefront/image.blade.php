@props(['image_url', 'alt' => '', 'caption' => '', 'link_url' => '', 'width' => 'full'])

{{-- One image. Its position follows the block's alignment (text-align), when it isn't full width. --}}
@php($size = ['full' => 'w-full', 'large' => 'w-full max-w-3xl', 'medium' => 'w-full max-w-xl', 'small' => 'w-full max-w-xs'][$width] ?? 'w-full')
<figure class="space-y-2" data-section="image">
    @if($link_url !== '')
        <a href="{{ $link_url }}" class="inline-block align-top {{ $size }}">
    @endif
    <img src="{{ $image_url }}" alt="{{ $alt }}" loading="lazy" class="inline-block align-top h-auto rounded-2xl bg-slate-100 {{ $link_url !== '' ? 'w-full' : $size }}">
    @if($link_url !== '')
        </a>
    @endif
    @if($caption !== '')
        <figcaption class="text-xs text-slate-500">{{ $caption }}</figcaption>
    @endif
</figure>
