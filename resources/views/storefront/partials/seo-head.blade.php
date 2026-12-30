{{--
    <title>, meta description, robots, canonical, Open Graph, Twitter Card and
    JSON-LD for every storefront page, from App\Services\Storefront\Seo (set by
    controllers) with the view's @section('title') / ('meta_description') as
    fallbacks. Inline @section values arrive HTML-escaped, so decode before
    they are escaped again here.
--}}
@php
    $seoTags = app(\App\Services\Storefront\Seo::class)->resolve(
        html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        html_entity_decode(trim($__env->yieldContent('meta_description')), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
    );
@endphp
    <title>{{ $seoTags['full_title'] }}</title>
@if($seoTags['description'])
    <meta name="description" content="{{ $seoTags['description'] }}">
@endif
@if($seoTags['noindex'])
    <meta name="robots" content="noindex, follow">
@endif
    <link rel="canonical" href="{{ $seoTags['canonical'] }}">
@foreach($seoTags['alternates'] as $language => $url)
    <link rel="alternate" hreflang="{{ $language }}" href="{{ $url }}">
@endforeach
    <meta property="og:site_name" content="{{ $seoTags['site_name'] }}">
    <meta property="og:type" content="{{ $seoTags['type'] }}">
    <meta property="og:title" content="{{ $seoTags['title'] }}">
@if($seoTags['description'])
    <meta property="og:description" content="{{ $seoTags['description'] }}">
@endif
    <meta property="og:url" content="{{ $seoTags['canonical'] }}">
@if($seoTags['image'])
    <meta property="og:image" content="{{ $seoTags['image'] }}">
@endif
    <meta name="twitter:card" content="{{ $seoTags['image'] ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $seoTags['title'] }}">
@if($seoTags['description'])
    <meta name="twitter:description" content="{{ $seoTags['description'] }}">
@endif
@if($seoTags['image'])
    <meta name="twitter:image" content="{{ $seoTags['image'] }}">
@endif
@foreach($seoTags['schemas'] as $schema)
    <script type="application/ld+json">{!! \App\Services\Storefront\Seo::json($schema) !!}</script>
@endforeach
