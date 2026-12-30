@props(['title' => null, 'subtitle' => null, 'slides' => []])

@if(count($slides) > 0)
{{--
    Full-bleed: the layout renders this component via @yield('hero'),
    placed as a sibling BEFORE the max-w-7xl mx-auto px-* wrapper that
    contains every other homepage section - so this is never nested
    inside a centered/padded container in the first place and needs no
    viewport-unit math to "break out" of one. (An earlier version used
    mx-[calc(50%-50vw)], which looks right but is off by half the
    scrollbar's width on each side, since 50vw includes the scrollbar
    while the marquee strip above it - a normal block element - does
    not; that's why it wasn't quite pixel-flush.)
    Corners are square here (no rounded-*), matching the marquee's own
    sharp edges - a rounded corner sitting at the literal screen edge
    would look broken. mb-16 replaces the space-y-16 gap it would have
    gotten from the sections wrapper it's no longer inside.
--}}
<div class="relative overflow-hidden shadow-lg bg-slate-900 min-h-[380px] sm:min-h-[440px] flex items-center mb-16">
    <div class="absolute inset-0 w-full h-full">
        @foreach($slides as $idx => $slide)
            <div class="hero-slide absolute inset-0 flex items-center transition-opacity duration-700 ease-in-out {{ $idx === 0 ? 'opacity-100' : 'opacity-0' }}" data-index="{{ $idx }}">
                @if(!empty($slide['image_url']))
                    <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('{{ $slide['image_url'] }}');"></div>
                @else
                    <div class="absolute inset-0 bg-brand-primary" style="background-color: var(--brand-primary);"></div>
                @endif
                <div class="absolute inset-0 bg-gradient-to-r rtl:bg-gradient-to-l from-slate-950/80 via-slate-950/50 to-transparent"></div>
                <div class="w-full max-w-xl mx-8 sm:mx-16 relative z-10 text-white space-y-4">
                    @if(!empty($slide['heading']))
                        <h1 class="text-3xl sm:text-5xl font-black leading-tight tracking-tight">{{ $slide['heading'] }}</h1>
                    @endif
                    @if(!empty($slide['subheading']))
                        <p class="text-xs sm:text-sm text-slate-200 leading-relaxed font-medium">{{ $slide['subheading'] }}</p>
                    @endif
                    @if(!empty($slide['cta_text']))
                        <div class="pt-4">
                            <a href="{{ $slide['cta_link'] ?: route('storefront.catalog.index') }}" class="inline-flex px-6 py-2.5 bg-brand-button text-brand-button-text text-xs font-bold rounded-full transition-all shadow-md hover:opacity-90" style="background-color: var(--brand-button); color: var(--brand-button-text);">
                                {{ $slide['cta_text'] }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    @if(count($slides) > 1)
        <div class="absolute bottom-6 left-1/2 -translate-x-1/2 flex gap-2 z-20">
            @foreach($slides as $idx => $slide)
                <button onclick="setHeroSlide({{ $idx }})" class="hero-dot w-2.5 h-2.5 rounded-full transition-all {{ $idx === 0 ? 'bg-white scale-125' : 'bg-white/40' }}" data-index="{{ $idx }}"></button>
            @endforeach
        </div>
        <button onclick="prevHeroSlide()" class="absolute start-4 p-2 bg-black/20 hover:bg-black/40 text-white rounded-full transition-colors z-20 hidden sm:block">
            <svg class="w-5 h-5 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
        </button>
        <button onclick="nextHeroSlide()" class="absolute end-4 p-2 bg-black/20 hover:bg-black/40 text-white rounded-full transition-colors z-20 hidden sm:block">
            <svg class="w-5 h-5 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
        </button>

        <script>
            (function() {
                let currentHeroIdx = 0;
                const slides = document.querySelectorAll('.hero-slide');
                const dots = document.querySelectorAll('.hero-dot');

                window.setHeroSlide = function(idx) {
                    currentHeroIdx = idx;
                    slides.forEach((slide, i) => {
                        slide.classList.toggle('opacity-0', i !== idx);
                        slide.classList.toggle('opacity-100', i === idx);
                    });
                    dots.forEach((dot, i) => {
                        dot.classList.toggle('bg-white/40', i !== idx);
                        dot.classList.toggle('bg-white', i === idx);
                        dot.classList.toggle('scale-125', i === idx);
                    });
                };

                window.nextHeroSlide = function() { setHeroSlide((currentHeroIdx + 1) % slides.length); };
                window.prevHeroSlide = function() { setHeroSlide((currentHeroIdx - 1 + slides.length) % slides.length); };

                if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    setInterval(window.nextHeroSlide, 5000);
                }
            })();
        </script>
    @endif
</div>
@endif
