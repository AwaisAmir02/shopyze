@props(['title' => null, 'subtitle' => null, 'ends', 'isOver' => false, 'endedText' => '', 'button' => null])

@php
    $left = $isOver ? 0 : (int) now()->diffInSeconds($ends);
    $parts = ['days' => [intdiv($left, 86400), __('days')], 'hours' => [intdiv($left, 3600) % 24, __('hours')], 'minutes' => [intdiv($left, 60) % 60, __('minutes')], 'seconds' => [$left % 60, __('seconds')]];
@endphp
<section class="space-y-4" data-section="countdown" @unless($isOver) data-countdown="{{ $ends->getTimestamp() }}" @endunless>
    <x-storefront.heading :title="$title" :subtitle="$subtitle" />
    @unless($isOver)
        <div data-countdown-running class="space-y-4">
            <div role="timer" class="inline-flex gap-2 sm:gap-3" dir="ltr">
                @foreach($parts as $part => [$value, $label])
                    <div class="min-w-16 px-3 py-3 rounded-2xl bg-slate-900 text-white text-center">
                        <span data-countdown-part="{{ $part }}" class="block text-2xl sm:text-3xl font-black tabular-nums leading-none">{{ str_pad($value, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="block text-[11px] font-semibold mt-1.5">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
            @if($button)<x-storefront.button :label="$button['label']" :url="$button['url']" />@endif
        </div>
    @endunless
    @if($endedText !== '')<p data-countdown-ended class="text-base font-bold text-slate-900 {{ $isOver ? '' : 'hidden' }}">{{ $endedText }}</p>@endif
</section>
