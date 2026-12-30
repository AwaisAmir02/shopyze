{{--
    Sidebar of the store admin and the super admin; on small screens a top bar
    whose button opens the menu above the page (resources/js/client-menu.js).
    $groups: heading ('' for none) => list of [label, route name, icon path data,
    route pattern that marks it as the current screen].
--}}
@props(['menuId', 'groups', 'user', 'logout'])
<aside class="group w-full md:w-64 bg-ink text-[#a3abb8] flex flex-col shrink-0 max-h-3/4 md:max-h-none">
    <div class="relative h-16 shrink-0 flex items-center justify-between gap-4 px-5 border-b border-white/10">
        {{ $brand }}
        <button type="button" data-menu-toggle aria-expanded="false" aria-controls="{{ $menuId }}" class="md:hidden shrink-0 px-3 py-1.5 rounded-xl border border-white/25 text-sm font-semibold text-white">
            <span class="group-data-open:hidden">Menu</span><span class="hidden group-data-open:inline">Close</span>
        </button>
    </div>
    <div id="{{ $menuId }}" class="hidden group-data-open:flex md:flex flex-1 min-h-0 flex-col">
        <div class="shrink-0 px-3 pt-4 pb-3 relative">
            <svg class="pointer-events-none absolute left-6 bottom-5.75 w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
            <input type="search" data-menu-filter aria-label="Search the menu" aria-controls="{{ $menuId }}-items" placeholder="Search menu" autocomplete="off" spellcheck="false"
                class="scheme-dark block w-full pl-9 pr-3 py-2 rounded-xl border border-white/20 bg-white/5 text-sm text-white placeholder-[#a3abb8] focus:outline-none focus:ring-2 focus:ring-accent">
        </div>
        <nav id="{{ $menuId }}-items" aria-label="Main" class="flex-1 px-3 pt-1 pb-4 overflow-y-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            @foreach($groups as $heading => $items)
                <div @if($heading) role="group" aria-label="{{ $heading }}" @endif class="{{ $loop->first ? '' : 'mt-5' }} space-y-0.5">
                    @if($heading)<p class="px-3 pb-1.5 font-heading text-xs font-bold text-white/60">{{ $heading }}</p>@endif
                    @foreach($items as [$label, $route, $icon, $pattern])
                        @php($current = request()->routeIs($pattern))
                        <a href="{{ route($route) }}" @if($current) aria-current="page" @endif class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-colors {{ $current ? 'bg-accent font-bold text-ink' : 'font-medium hover:bg-white/10 hover:text-white' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            @endforeach
            <p data-menu-empty role="status" class="px-3 text-sm"></p>
        </nav>
        <div class="p-4 border-t border-white/10 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-white truncate">{{ $user->name }}</p>
                <p class="text-xs truncate">{{ $user->email }}</p>
            </div>
            <form action="{{ route($logout) }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" class="p-2 rounded-xl hover:bg-white/10 hover:text-white transition-colors" title="Log Out" aria-label="Log out">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                </button>
            </form>
        </div>
    </div>
    {{-- Every screen is a new page, whose menu starts at the top. This runs after all of the sidebar, which decides
         how tall the menu is, and before the page is painted, so nothing jumps.
         Only the menu is scrolled: scrollIntoView() could move the page behind it too.
         client-menu.js calls it again when the menu opens on a small screen, where it has no height until then. --}}
    <script>
        (function (nav) {
            nav.showCurrent = function () {
                var current = nav.querySelector('[aria-current]');
                if (!current || !nav.clientHeight) return;
                var frame = nav.getBoundingClientRect(), item = current.getBoundingClientRect(), space = 48; // part of its neighbors too
                if (item.top < frame.top) nav.scrollTop -= frame.top - item.top + space;
                else if (item.bottom > frame.bottom) nav.scrollTop += item.bottom - frame.bottom + space;
            };
            nav.showCurrent();
        })(document.getElementById(@js($menuId . '-items')));
    </script>
</aside>
