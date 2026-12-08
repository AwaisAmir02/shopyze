@props(['title' => null, 'subtitle' => null, 'html' => ''])

{{-- $html is sanitized by App\Support\RichText (SectionRenderer) before it gets here. --}}
<section class="space-y-4">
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
    <div class="cms-content">{!! $html !!}</div>
</section>
