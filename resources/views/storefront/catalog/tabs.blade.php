{{-- Description, reviews and video. They are written one below the other; the script makes tabs of them when there are several. --}}
@php
    $description = \App\Support\RichText::sanitize($product->description);
    $hasDescription = ! \App\Support\RichText::isBlank($description);
    $videoSrc = $product->videoEmbedUrl();
    $hasVideo = $videoSrc || $product->video_path;
@endphp
@if($hasDescription || $product->rating_count > 0 || $hasVideo)
<div data-tabs class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm flex flex-col gap-6">
    @if($hasDescription)
        <section id="description" data-tab="{{ __('Description') }}" class="scroll-mt-20 space-y-3" aria-labelledby="description-title">
            <h2 id="description-title" data-tab-title class="text-xl font-bold text-slate-900">{{ __('Description') }}</h2>
            <div dir="auto" class="cms-content max-w-3xl text-sm text-slate-600 leading-relaxed break-words">{!! $description !!}</div>
        </section>
    @endif

    @include('storefront.catalog.reviews')

    @if($hasVideo)
        <section id="video" data-tab="{{ __('Video') }}" class="scroll-mt-20 space-y-3" aria-labelledby="video-title">
            <h2 id="video-title" data-tab-title class="text-xl font-bold text-slate-900">{{ __('Video') }}</h2>
            <div class="max-w-3xl">
                @if($videoSrc)
                    <x-storefront.video-embed :src="$videoSrc" />
                @else
                    <video src="{{ $product->video_path }}" controls playsinline preload="metadata" aria-label="{{ $product->name }}" class="w-full max-h-[70vh] rounded-2xl bg-slate-900"></video>
                @endif
            </div>
        </section>
    @endif
</div>
<script>
    (function () {
        const box = document.querySelector('[data-tabs]');
        const panels = [...box.querySelectorAll('[data-tab]')];
        if (panels.length < 2) return;

        const list = document.createElement('div');
        list.setAttribute('role', 'tablist');
        list.className = 'flex gap-x-6 overflow-x-auto border-b border-slate-200';
        const tabs = panels.map((panel, i) => {
            const tab = document.createElement('button');
            tab.type = 'button';
            tab.id = 'tab-' + panel.id;
            tab.setAttribute('role', 'tab');
            tab.setAttribute('aria-controls', panel.id);
            tab.textContent = panel.dataset.tab;
            tab.addEventListener('click', () => open(i));
            tab.addEventListener('keydown', (e) => {
                const back = document.dir === 'rtl' ? 'ArrowRight' : 'ArrowLeft', on = document.dir === 'rtl' ? 'ArrowLeft' : 'ArrowRight';
                const to = { [back]: i - 1, [on]: i + 1, Home: 0, End: panels.length - 1 }[e.key];
                if (to === undefined) return;
                e.preventDefault();
                open((to + panels.length) % panels.length);
                list.querySelector('[aria-selected="true"]').focus();
            });
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', tab.id);
            panel.tabIndex = 0;
            panel.querySelector('[data-tab-title]')?.classList.add('sr-only');
            return tab;
        });
        list.append(...tabs);
        box.prepend(list);

        function open(chosen) {
            panels.forEach((panel, i) => {
                const isOpen = i === chosen;
                if (!isOpen && !panel.hidden) {
                    // A video that can't be seen shouldn't be heard.
                    panel.querySelector('video')?.pause();
                    const frame = panel.querySelector('iframe');
                    if (frame && list.dataset.isReady) frame.src = frame.src;
                }
                panel.hidden = !isOpen;
                tabs[i].setAttribute('aria-selected', isOpen ? 'true' : 'false');
                tabs[i].tabIndex = isOpen ? 0 : -1;
                tabs[i].className = 'shrink-0 -mb-px pb-3 pt-1 text-sm font-bold border-b-2 transition-colors ' + (isOpen ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500 hover:text-slate-900');
            });
            list.dataset.isReady = '1';
        }

        // Links such as the stars' go to a part that may be in a closed tab.
        const at = (hash) => panels.findIndex((panel) => '#' + panel.id === hash);
        open(Math.max(0, at(location.hash)));
        if (at(location.hash) > 0) box.scrollIntoView();
        window.addEventListener('hashchange', () => at(location.hash) >= 0 && open(at(location.hash)));
        document.addEventListener('click', (e) => {
            const link = e.target.closest('a[href^="#"]');
            if (link && at(link.hash) >= 0) open(at(link.hash));
        });
    })();
</script>
@endif
