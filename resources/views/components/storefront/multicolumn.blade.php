@props(['title' => null, 'subtitle' => null, 'items' => []])

<section class="space-y-6" data-section="multicolumn">
    <x-storefront.heading :title="$title" :subtitle="$subtitle" />
    <div class="block-grid grid grid-cols-1 sm:grid-cols-2 gap-6 {{ count($items) === 4 ? 'lg:grid-cols-4' : (count($items) > 2 ? 'lg:grid-cols-3' : '') }}">
        @foreach($items as $item)
            <div class="space-y-2 min-w-0">
                @if($item['icon'])
                    <span class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-accent-light text-accent" aria-hidden="true">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $item['icon'] }}"></path></svg>
                    </span>
                @endif
                @if(filled($item['heading']))<h3 class="text-base font-extrabold text-slate-900 tracking-tight">{{ $item['heading'] }}</h3>@endif
                @if(filled($item['text']))<p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line break-words">{{ $item['text'] }}</p>@endif
                @if($item['link_url'])<a href="{{ $item['link_url'] }}" class="inline-block text-sm font-bold text-accent hover:underline">{{ $item['link_label'] }}</a>@endif
            </div>
        @endforeach
    </div>
</section>
