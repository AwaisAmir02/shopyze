@props(['title' => null, 'subtitle' => null, 'html', 'css' => '', 'textColor' => null])

{{-- The owner's code, in a frame that the browser treats as another site (CustomHtmlBlock). The escaping keeps it inside srcdoc; a view that is not rendered to a string first would not be escaped. --}}
<section class="space-y-6" data-section="custom-html">
    <x-storefront.heading :title="$title" :subtitle="$subtitle" />
    <iframe data-custom-html title="{{ $title ?: __('More from this store') }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"
        sandbox="allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox allow-top-navigation-by-user-activation"
        class="block w-full h-40 border-0" srcdoc="{{ view('storefront.partials.custom-html-frame', compact('html', 'css', 'textColor'))->render() }}"></iframe>
</section>
