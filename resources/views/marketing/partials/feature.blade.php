{{-- One feature: words beside a screenshot. $flip puts the screenshot first on wide screens. --}}
<div class="grid items-center gap-8 lg:grid-cols-2 lg:gap-16">
    <div class="{{ ($flip ?? false) ? 'lg:order-2' : '' }}">
        <{{ $tag = $tag ?? 'h2' }} class="text-2xl font-extrabold sm:text-3xl">{{ $title }}</{{ $tag }}>
        <p class="mt-4 text-lg leading-relaxed text-muted">{{ $text }}</p>
        <ul class="mt-6 space-y-3">
            @foreach ($points as $point)
                <li class="flex gap-3">
                    <svg class="mt-1 h-4 w-4 shrink-0 text-accent-text" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                    {{ $point }}
                </li>
            @endforeach
        </ul>
    </div>
    @include('marketing.partials.shot', ['name' => $image, 'widths' => [600, 1200], 'sizes' => '(min-width: 1024px) 580px, 100vw', 'alt' => $alt, 'class' => 'rounded-xl border border-line'])
</div>
