@props(['title' => null, 'subtitle' => null, 'badges' => [], 'look' => 'plain'])

<section class="space-y-4" data-section="trust-badges">
    <x-storefront.heading :title="$title" :subtitle="$subtitle" />
    <ul class="inline-flex flex-wrap gap-y-4 {{ $look === 'boxes' ? 'gap-x-4' : 'gap-x-8' }}">
        @foreach($badges as $badge)
            <li class="flex items-center gap-2.5 text-sm font-semibold {{ $look === 'boxes' ? 'px-4 py-3 rounded-2xl bg-white text-slate-900 border border-slate-200' : '' }}">
                <svg class="w-6 h-6 shrink-0 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $badge['icon'] }}"></path></svg>
                {{ $badge['text'] }}
            </li>
        @endforeach
    </ul>
</section>
