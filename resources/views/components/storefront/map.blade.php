@props(['title' => null, 'subtitle' => null, 'address', 'hours' => '', 'phone' => '', 'height' => 'medium', 'src', 'directions'])

{{-- $src and $directions are made by MapBlock from the address, never taken from input. --}}
<section class="space-y-4" data-section="map">
    <x-storefront.heading :title="$title" :subtitle="$subtitle" />
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="md:col-span-2 rounded-2xl overflow-hidden bg-slate-100 {{ ['small' => 'h-56', 'large' => 'h-[30rem]'][$height] ?? 'h-80' }}">
            <iframe src="{{ $src }}" title="{{ __('Map: :address', ['address' => $address]) }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" sandbox="allow-scripts allow-same-origin allow-popups" class="w-full h-full border-0"></iframe>
        </div>
        <div class="space-y-4 text-sm text-slate-600">
            <p class="font-semibold text-slate-900 break-words">{{ $address }}</p>
            @if($hours !== '')
                <div>
                    <h3 class="font-bold text-slate-900">{{ __('Opening hours') }}</h3>
                    <p class="whitespace-pre-line">{{ $hours }}</p>
                </div>
            @endif
            @if($phone !== '')<p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" dir="ltr" class="hover:text-accent">{{ $phone }}</a></p>@endif
            <p><a href="{{ $directions }}" target="_blank" rel="noopener" class="font-bold text-accent hover:underline">{{ __('Get directions') }}</a></p>
        </div>
    </div>
</section>
