{{-- A product screenshot: public/images/marketing/<name>-<width>.webp, in two sizes. --}}
@php([$small, $large] = $widths)
@php($size = getimagesize(public_path("images/marketing/{$name}-{$large}.webp")))
<img src="/images/marketing/{{ $name }}-{{ $small }}.webp"
     srcset="/images/marketing/{{ $name }}-{{ $small }}.webp {{ $small }}w, /images/marketing/{{ $name }}-{{ $large }}.webp {{ $large }}w"
     sizes="{{ $sizes }}" width="{{ $size[0] }}" height="{{ $size[1] }}" alt="{{ $alt }}"
     @if ($eager ?? false) fetchpriority="high" @else loading="lazy" @endif decoding="async" class="h-auto w-full {{ $class ?? '' }}">
