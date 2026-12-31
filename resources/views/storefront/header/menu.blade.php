{{-- The bar with the header menu ($headerMenu, view composer). $part: App\Services\Builder\Blocks\Regions\HeaderMenuBlock; not set for the standard header. --}}
        <div class="border-t border-slate-100 bg-white sticky top-0 z-40 shadow-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-2">
                <!-- All Categories drawer trigger -->
                <button type="button" data-drawer-open="categories-drawer" aria-controls="categories-drawer" aria-expanded="false"
                    class="flex items-center gap-1.5 py-3 pe-4 border-e border-slate-100 text-xs font-bold text-slate-700 hover:text-accent transition-colors shrink-0 whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                    {{ __('Menu') }}
                </button>

                {{-- A scrolling bar would cut the dropdowns off, so with dropdowns it wraps instead. --}}
                <nav class="flex items-center gap-1 overflow-x-auto{{ collect($headerMenu)->contains(fn ($item) => $item['children']) ? ' md:flex-wrap md:overflow-visible' : '' }} py-1 no-scrollbar text-xs font-bold text-slate-600 min-w-0">
                    @foreach($headerMenu as $navItem)
                        <div class="relative group shrink-0 flex items-center"{!! $navItem['children'] ? ' data-nav-dropdown' : '' !!}>
                            <a{!! $navItem['url'] ? ' href="' . e($navItem['url']) . '"' : '' !!} class="flex items-center gap-1.5 {{ $navItem['children'] ? 'ps-3 pe-1.5' : 'px-3' }} py-2.5 hover:text-accent transition-colors whitespace-nowrap {{ $navItem['active'] ? 'text-accent' : '' }}">
                                {{ $navItem['label'] }}
                                @if($navItem['badge'])
                                    <span class="px-1.5 py-0.5 text-[9px] font-black uppercase rounded bg-rose-500 text-white leading-none">{{ $navItem['badge'] }}</span>
                                @endif
                            </a>
                            @if($navItem['children'])
                                <button type="button" data-nav-toggle="{{ $loop->index }}" aria-expanded="false" aria-label="{{ __('What is under :name', ['name' => $navItem['label']]) }}" class="self-stretch pe-3 hover:text-accent transition-colors">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                                </button>
                                <div class="absolute start-0 top-full hidden group-hover:block group-data-open:block bg-white border border-slate-100 rounded-xl shadow-lg py-2 min-w-[180px] z-50">
                                    @foreach($navItem['children'] as $child)
                                        <a{!! $child['url'] ? ' href="' . e($child['url']) . '"' : '' !!} class="flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 hover:text-accent whitespace-nowrap {{ $child['active'] ? 'text-accent' : '' }}">
                                            {{ $child['label'] }}
                                            @if($child['badge'])
                                                <span class="px-1.5 py-0.5 text-[9px] font-black uppercase rounded bg-rose-500 text-white leading-none">{{ $child['badge'] }}</span>
                                            @endif
                                        </a>
                                        @foreach($child['children'] as $grandchild)
                                            <a href="{{ $grandchild['url'] }}" class="block ps-8 pe-4 py-1.5 text-xs font-medium text-slate-500 hover:bg-slate-50 hover:text-accent whitespace-nowrap {{ $grandchild['active'] ? 'text-accent' : '' }}">{{ $grandchild['label'] }}</a>
                                        @endforeach
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </nav>
@if(($part['badge'] ?? 'show') === 'show')
                <div class="hidden lg:flex items-center text-xs font-bold text-emerald-600 shrink-0 gap-1.5 ms-auto ps-4">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>{{ filled($part['badge_text'] ?? null) ? $part['badge_text'] : (app('tenant')->trust_badge_1 ?? __('Fast Delivery')) }}</span>
                </div>
@endif
            </div>
        </div>
