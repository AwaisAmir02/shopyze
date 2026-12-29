{{-- The closing call to start a trial: $title, and $href unless it is the pricing page. --}}
<section class="bg-accent px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-8">
        <div>
            <h2 class="text-3xl font-extrabold sm:text-4xl">{{ $title }}</h2>
            <p class="mt-3 text-lg">Try everything free for {{ $trialDays }} {{ Str::plural('day', $trialDays) }}. No card needed.</p>
        </div>
        <a href="{{ $href ?? route('marketing.pricing') }}" class="btn bg-ink px-7 py-4 text-white hover:bg-black">Start your free trial</a>
    </div>
</section>
