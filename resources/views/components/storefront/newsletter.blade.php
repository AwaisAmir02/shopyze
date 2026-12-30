@props(['title' => null, 'subtitle' => null, 'text' => '', 'button_label' => ''])

@php($field = 'newsletter-' . uniqid())
<section class="space-y-4" data-section="newsletter">
    <x-storefront.heading :title="$title" :subtitle="$subtitle" />
    @if($text !== '')<p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line">{{ $text }}</p>@endif
    <form action="{{ route('storefront.newsletter.subscribe') }}" method="POST" class="inline-flex flex-wrap gap-2 w-full max-w-md">
        @csrf
        <input type="hidden" name="from" value="block">
        <label for="{{ $field }}" class="sr-only">{{ __('Email Address') }}</label>
        <input type="email" name="email" id="{{ $field }}" required maxlength="255" autocomplete="email" placeholder="{{ __('Email Address') }}" class="flex-1 min-w-48 px-4 py-2.5 rounded-xl text-sm bg-white text-slate-900 border border-slate-200 focus:outline-none focus:ring-2 focus:ring-accent">
        <button type="submit" class="px-6 py-2.5 bg-accent hover:bg-accent-hover text-white text-sm font-bold rounded-xl transition-all">{{ $button_label !== '' ? $button_label : __('Subscribe') }}</button>
    </form>
</section>
