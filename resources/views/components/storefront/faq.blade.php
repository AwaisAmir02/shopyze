@props(['title' => null, 'subtitle' => null, 'items' => [], 'openFirst' => false])

<section class="space-y-4" data-section="faq">
    <x-storefront.heading :title="$title" :subtitle="$subtitle" />
    <div class="divide-y divide-slate-200 border-y border-slate-200">
        @foreach($items as $item)
            <details class="group/faq" @if($openFirst && $loop->first) open @endif>
                <summary class="flex items-center justify-between gap-4 py-4 cursor-pointer text-sm font-bold text-slate-900">
                    <span class="flex-1">{{ $item['question'] }}</span>
                    <svg class="w-4 h-4 shrink-0 text-slate-500 transition-transform group-open/faq:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                </summary>
                <p class="pb-5 text-sm text-slate-600 leading-relaxed whitespace-pre-line break-words">{{ $item['answer'] }}</p>
            </details>
        @endforeach
    </div>
</section>
