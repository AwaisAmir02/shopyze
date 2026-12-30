{{-- Store info and the footer menu ($footerMenu, view composer; empty: the standard columns). $part: App\Services\Builder\Blocks\Regions\FooterMainBlock; not set for the standard footer. --}}
@php
    $footerCategories = $footerMenu ? collect() : \App\Models\Category::whereNull('parent_id')->orderBy('name')->get();
@endphp
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 grid grid-cols-1 md:grid-cols-4 gap-8">
            <!-- Column 1: Store Intro -->
            <div class="space-y-4">
                <a href="{{ route('storefront.catalog.index') }}" class="text-lg font-black text-slate-900 tracking-tight flex items-center gap-2">
                    @if(app('tenant')->logo_path)
                        <img src="{{ app('tenant')->logo_path }}" alt="{{ app('tenant')->name }}" class="h-8 max-w-[150px] object-contain">
                    @else
                        <span class="p-1 bg-accent rounded text-white">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                        </span>
                        <span class="font-extrabold text-slate-950">{{ app('tenant')->name }}</span>
                    @endif
                </a>
                <p class="text-xs text-slate-400 font-medium leading-relaxed">
                    {{ filled($part['about'] ?? null) ? $part['about'] : (app('tenant')->about_text ?? (app('tenant')->tagline ?? __('Premium shopping experience powered by GetShopyze.'))) }}
                </p>
@if(($part['social'] ?? 'show') === 'show')
                <div class="flex gap-3 text-slate-400">
                    @if(app('tenant')->facebook_url)
                        <a href="{{ app('tenant')->facebook_url }}" target="_blank" rel="noopener" class="hover:text-accent transition-colors">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        </a>
                    @endif
                    @if(app('tenant')->instagram_url)
                        <a href="{{ app('tenant')->instagram_url }}" target="_blank" rel="noopener" class="hover:text-accent transition-colors">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                        </a>
                    @endif
                    @if(app('tenant')->whatsapp_url)
                        <a href="{{ app('tenant')->whatsapp_url }}" target="_blank" rel="noopener" class="hover:text-accent transition-colors">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.297-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.29.173-1.414-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884M20.52 3.449C18.24 1.245 15.196 0 11.945 0 5.36 0 .001 5.373.001 11.978c0 2.096.546 4.142 1.585 5.945L0 24l6.335-1.652a11.882 11.882 0 005.605 1.428h.005c6.585 0 11.945-5.373 11.945-11.978 0-3.194-1.247-6.199-3.37-8.349"/></svg>
                        </a>
                    @endif
                    @if(app('tenant')->youtube_url)
                        <a href="{{ app('tenant')->youtube_url }}" target="_blank" rel="noopener" class="hover:text-accent transition-colors">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                        </a>
                    @endif
                    @if(app('tenant')->tiktok_url)
                        <a href="{{ app('tenant')->tiktok_url }}" target="_blank" rel="noopener" class="hover:text-accent transition-colors">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12.53.02C13.84 0 15.14.01 16.44 0c.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
                        </a>
                    @endif
                </div>
@endif
                @if($footerMenu && (app('tenant')->footer_address || app('tenant')->contact_phone || app('tenant')->contact_email))
                    <div class="text-xs text-slate-400 font-medium">
                        <span class="block font-semibold text-slate-500">{{ __('Contact Us') }}</span>
                        @foreach(array_filter([app('tenant')->footer_address, app('tenant')->contact_phone, app('tenant')->contact_email]) as $line)
                            <span class="block break-words">{{ $line }}</span>
                        @endforeach
                    </div>
                @endif
            </div>

            @if($footerMenu)
                @php
                    // The store's footer menu: a column per item that has links under it, and one for the rest.
                    [$footerColumns, $footerLinks] = collect($footerMenu)->partition(fn ($item) => $item['children']);
                    $footerColumns = $footerLinks->isEmpty() ? $footerColumns : $footerColumns->push(['label' => __('Quick Links'), 'url' => null, 'children' => $footerLinks->all()]);
                @endphp
                @foreach($footerColumns as $column)
                    <div class="space-y-4">
                        <h4 class="text-xs font-bold text-slate-900 uppercase tracking-widest">@if($column['url'])<a href="{{ $column['url'] }}" class="hover:text-accent transition-colors">{{ $column['label'] }}</a>@else{{ $column['label'] }}@endif</h4>
                        <ul class="space-y-2 text-xs font-semibold text-slate-500">
                            @foreach($column['children'] as $link)
                                <li>
                                    @if($link['url'])<a href="{{ $link['url'] }}" class="hover:text-accent transition-colors">{{ $link['label'] }}</a>@else{{ $link['label'] }}@endif
                                    @if($link['children'])
                                        <ul class="mt-2 ps-3 space-y-2 font-medium text-slate-400">
                                            @foreach($link['children'] as $sub)
                                                <li><a href="{{ $sub['url'] }}" class="hover:text-accent transition-colors">{{ $sub['label'] }}</a></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            @else
            <!-- Column 2: Shop -->
            <div class="space-y-4">
                <h4 class="text-xs font-bold text-slate-900 uppercase tracking-widest">{{ __('Shop') }}</h4>
                <ul class="space-y-2 text-xs font-semibold text-slate-500">
                    @forelse($footerCategories as $navCat)
                        <li><a href="{{ $navCat->url() }}" class="hover:text-accent transition-colors">{{ $navCat->name }}</a></li>
                    @empty
                        <li><a href="{{ route('storefront.catalog.index') }}" class="hover:text-accent transition-colors">{{ __('All Products') }}</a></li>
                    @endforelse
                </ul>
            </div>

            <!-- Column 3: Customer Service -->
            <div class="space-y-4">
                <h4 class="text-xs font-bold text-slate-900 uppercase tracking-widest">{{ __('Customer Service') }}</h4>
                <ul class="space-y-2 text-xs font-semibold text-slate-500">
                    <li><a href="{{ auth('customer')->check() ? route('storefront.account.index') : route('storefront.track') }}" class="hover:text-accent transition-colors">{{ __('Track Your Order') }}</a></li>
                    <li><a href="{{ route('storefront.page', 'returns') }}" class="hover:text-accent transition-colors">{{ __('Returns & Refunds Policy') }}</a></li>
                    <li>
                        <span class="block text-slate-500">{{ __('Contact Us') }}</span>
                        @if(app('tenant')->footer_address)
                            <span class="block text-slate-400 font-medium normal-case">{{ app('tenant')->footer_address }}</span>
                        @endif
                        @if(app('tenant')->contact_phone)
                            <span class="block text-slate-400 font-medium normal-case">{{ app('tenant')->contact_phone }}</span>
                        @endif
                        @if(app('tenant')->contact_email)
                            <span class="block text-slate-400 font-medium normal-case">{{ app('tenant')->contact_email }}</span>
                        @endif
                    </li>
                    <li><a href="{{ route('storefront.page', 'faq') }}" class="hover:text-accent transition-colors">{{ __('Frequently Asked Questions') }}</a></li>
                </ul>
            </div>

            <!-- Column 4: Company Info -->
            <div class="space-y-4">
                <h4 class="text-xs font-bold text-slate-900 uppercase tracking-widest">{{ __('Company') }}</h4>
                <ul class="space-y-2 text-xs font-semibold text-slate-500">
                    <li><a href="{{ route('storefront.page', 'about') }}" class="hover:text-accent transition-colors">{{ __('About Us') }}</a></li>
                    <li><a href="{{ route('storefront.page', 'privacy') }}" class="hover:text-accent transition-colors">{{ __('Privacy Policy') }}</a></li>
                    <li><a href="{{ route('storefront.page', 'terms') }}" class="hover:text-accent transition-colors">{{ __('Terms & Conditions') }}</a></li>
                </ul>
            </div>
            @endif
        </div>
