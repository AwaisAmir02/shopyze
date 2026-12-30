@props(['title' => null, 'subtitle' => null, 'testimonials' => collect()])

@php $uid = 'testimonials-' . uniqid(); @endphp

@if($testimonials->isNotEmpty())
<div class="space-y-6 bg-slate-50 border border-slate-100 rounded-3xl p-6 sm:p-8" id="{{ $uid }}">
    @if($title || $subtitle)
        <div class="text-center space-y-1">
            @if($title)<h3 class="text-xl font-extrabold text-slate-900 tracking-tight">{{ $title }}</h3>@endif
            @if($subtitle)<p class="text-xs text-slate-400">{{ $subtitle }}</p>@endif
        </div>
    @endif

    <div class="relative max-w-2xl mx-auto">
        @foreach($testimonials as $idx => $t)
            <div class="testimonial-slide {{ $idx === 0 ? '' : 'hidden' }} text-center space-y-4">
                @if($t->rating)
                    <div class="flex items-center justify-center gap-0.5 text-amber-400">
                        @for($i = 1; $i <= 5; $i++)
                            <svg class="w-4 h-4 {{ $i > $t->rating ? 'text-slate-200' : '' }} fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path></svg>
                        @endfor
                    </div>
                @endif
                @if($t->title)
                    <p class="font-bold text-slate-900">{{ $t->title }}</p>
                @endif
                <p class="text-sm text-slate-600 leading-relaxed">&ldquo;{{ $t->body }}&rdquo;</p>
                <div class="flex items-center justify-center gap-2 pt-2">
                    @if($t->image_url)
                        <img src="{{ $t->image_url }}" alt="{{ $t->customer_name }}" class="w-8 h-8 rounded-full object-cover">
                    @endif
                    <span class="text-xs font-bold text-slate-800">{{ $t->customer_name }}</span>
                    @if($t->verified)
                        <span class="text-[9px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-100 px-1.5 py-0.5 rounded uppercase">{{ __('Verified') }}</span>
                    @endif
                    @if($t->product)
                        <span class="text-[10px] text-slate-400">&middot; {{ $t->product->name }}</span>
                    @endif
                </div>
            </div>
        @endforeach

        @if($testimonials->count() > 1)
            <div class="flex items-center justify-center gap-4 pt-6">
                <button type="button" onclick="moveTestimonial('{{ $uid }}', -1)" class="p-2 rounded-full border border-slate-200 text-slate-500 hover:bg-white transition-colors">
                    <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
                </button>
                <div class="flex gap-1.5">
                    @foreach($testimonials as $idx => $t)
                        <span class="testimonial-dot w-1.5 h-1.5 rounded-full {{ $idx === 0 ? 'bg-accent' : 'bg-slate-300' }}" data-index="{{ $idx }}"></span>
                    @endforeach
                </div>
                <button type="button" onclick="moveTestimonial('{{ $uid }}', 1)" class="p-2 rounded-full border border-slate-200 text-slate-500 hover:bg-white transition-colors">
                    <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                </button>
            </div>

            <script>
                (function() {
                    window.testimonialState = window.testimonialState || {};
                    window.testimonialState['{{ $uid }}'] = 0;

                    window.moveTestimonial = function(uid, dir) {
                        const container = document.getElementById(uid);
                        const slides = container.querySelectorAll('.testimonial-slide');
                        const dots = container.querySelectorAll('.testimonial-dot');
                        let idx = window.testimonialState[uid];
                        idx = (idx + dir + slides.length) % slides.length;
                        window.testimonialState[uid] = idx;
                        slides.forEach((s, i) => s.classList.toggle('hidden', i !== idx));
                        dots.forEach((d, i) => {
                            d.classList.toggle('bg-accent', i === idx);
                            d.classList.toggle('bg-slate-300', i !== idx);
                        });
                    };

                    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                        setInterval(() => window.moveTestimonial('{{ $uid }}', 1), 6000);
                    }
                })();
            </script>
        @endif
    </div>
</div>
@endif
