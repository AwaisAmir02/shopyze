{{-- The moving offer text. $part: App\Services\Builder\Blocks\Regions\OfferStripBlock; not set for the standard header. --}}
@php($offerText = filled($part['text'] ?? null) ? $part['text'] : app('tenant')->offer_marquee_text)
            <div class="bg-brand-primary text-white py-1.5 overflow-hidden" style="background-color: var(--brand-primary);">
                <div class="flex whitespace-nowrap" dir="ltr">
                    <div class="marquee-track flex shrink-0">
                        @for($i = 0; $i < 8; $i++)
                            <span class="text-[11px] font-bold uppercase tracking-wider px-6">{{ $offerText }}</span>
                        @endfor
                    </div>
                    <div class="marquee-track flex shrink-0" aria-hidden="true">
                        @for($i = 0; $i < 8; $i++)
                            <span class="text-[11px] font-bold uppercase tracking-wider px-6">{{ $offerText }}</span>
                        @endfor
                    </div>
                </div>
            </div>
