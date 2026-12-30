{{-- The announcement bar. $part: App\Services\Builder\Blocks\Regions\AnnouncementBlock; not set for the standard header. --}}
            <div class="bg-slate-900 text-white text-[11px] font-medium py-2 px-4 sm:px-6 lg:px-8">
                <div class="max-w-7xl mx-auto flex items-center justify-between gap-4">
                    <div class="truncate">
                        {{ filled($part['text'] ?? null) ? $part['text'] : (app('tenant')->announcement_bar_text ?? app('tenant')->promo_text ?? __('Welcome to :store!', ['store' => app('tenant')->name])) }}
                    </div>
@if(($part['links'] ?? 'show') === 'show')
                    <div class="flex items-center gap-4 text-slate-300 shrink-0">
                        <a href="{{ auth('customer')->check() ? route('storefront.account.index') : route('storefront.track') }}" class="hover:text-white transition-colors hidden sm:inline">{{ __('Track Order') }}</a>
                        <span class="w-1 h-1 rounded-full bg-slate-700 hidden sm:inline"></span>
                        <a href="#footer-contact" class="hover:text-white transition-colors hidden sm:inline">{{ __('Help & Contact') }}</a>
                        <span class="w-1 h-1 rounded-full bg-slate-700"></span>
                        @if(auth('customer')->check())
                            <a href="{{ route('storefront.account.index') }}" class="hover:text-white transition-colors font-bold text-accent">{{ __('Hello, :name', ['name' => auth('customer')->user()->name]) }}</a>
                        @else
                            <a href="{{ route('storefront.login') }}" class="hover:text-white transition-colors">{{ __('Login / My Account') }}</a>
                        @endif
                    </div>
@endif
                </div>
            </div>
