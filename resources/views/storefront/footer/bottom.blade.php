{{-- Copyright and payment icons. $part: App\Services\Builder\Blocks\Regions\FooterBottomBlock; not set for the standard footer. --}}
        <div class="border-t border-slate-100 bg-slate-50/50 py-8 px-4 sm:px-6 lg:px-8">
            <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-between gap-4">
                <p class="text-xs text-slate-400 font-semibold">&copy; {{ filled($part['copyright'] ?? null) ? $part['copyright'] : date('Y') . ' ' . app('tenant')->name }}. {{ __('Powered by') }} <span class="font-bold text-slate-650">{{ __('GetShopyze') }}</span>.</p>

@if(($part['payment_icons'] ?? 'show') === 'show')
                {{-- Only what this store takes: cards go through its own Safepay account. --}}
                <div class="flex items-center gap-2.5 opacity-80">
                    @if(\App\Services\Orders\OnlinePayments::isOffered(app('tenant')))
                    <span class="w-10 h-6 bg-white border border-slate-200 rounded flex items-center justify-center font-bold text-[9px] text-[#1A1F71] font-sans">{{ __('VISA') }}</span>
                    <span class="w-10 h-6 bg-white border border-slate-200 rounded flex items-center justify-center font-bold text-[9px] text-[#EB001B] font-sans">{{ __('MC') }}</span>
                    @endif
                    <span class="w-10 h-6 bg-white border border-slate-200 rounded flex items-center justify-center font-bold text-[8px] text-slate-650 font-sans tracking-wide">{{ __('COD') }}</span>
                </div>
@endif
            </div>
        </div>
