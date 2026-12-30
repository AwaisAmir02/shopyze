@props(['title' => null, 'subtitle' => null, 'src', 'caption' => null])

{{-- $src is built by App\Support\VideoEmbed from a validated YouTube/Vimeo id, never taken from input. --}}
<section class="space-y-4" data-section="video">
    @if($title || $subtitle)
        <div>
            @if($title)
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">{{ $title }}</h2>
            @endif
            @if($subtitle)
                <p class="text-sm text-slate-500 font-medium mt-1">{{ $subtitle }}</p>
            @endif
        </div>
    @endif
    <figure class="space-y-2">
        <div class="relative w-full aspect-video rounded-2xl overflow-hidden bg-slate-900">
            <iframe src="{{ $src }}" title="{{ $title ?: __('Video') }}" class="absolute inset-0 w-full h-full" loading="lazy"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"
                referrerpolicy="strict-origin-when-cross-origin" allowfullscreen
                sandbox="allow-scripts allow-same-origin allow-presentation allow-popups"></iframe>
        </div>
        @if($caption)
            <figcaption class="text-xs text-slate-500 text-center">{{ $caption }}</figcaption>
        @endif
    </figure>
</section>
