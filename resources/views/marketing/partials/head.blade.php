{{-- Everything search engines and link previews read. A page sets the "title"
     and "description" sections, and "noindex" when it shouldn't be found. --}}
@php
    $home = \App\Support\TenantUrl::toHost(\App\Support\TenantUrl::centralDomain());
    $base = rtrim($home, '/');
    $title = trim($__env->yieldContent('title'));
    $description = trim($__env->yieldContent('description'));
    $path = request()->path();
    $canonical = $path === '/' ? $home : $base . '/' . $path;
    $organization = ['@type' => 'Organization', '@id' => $home . '#organization', 'name' => 'GetShopyze', 'url' => $home, 'logo' => $base . '/brand/icon-512.png'];
    $website = ['@type' => 'WebSite', '@id' => $home . '#website', 'name' => 'GetShopyze', 'url' => $home, 'publisher' => ['@id' => $home . '#organization']];
@endphp
<title>{!! $title !!}</title>
<meta name="description" content="{!! $description !!}">
@hasSection('noindex')
    <meta name="robots" content="noindex">
@else
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:url" content="{{ $canonical }}">
@endif
<meta property="og:type" content="website">
<meta property="og:site_name" content="GetShopyze">
<meta property="og:title" content="{!! $title !!}">
<meta property="og:description" content="{!! $description !!}">
<meta property="og:image" content="{{ $base }}/brand/og.png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="GetShopyze">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{!! $title !!}">
<meta name="twitter:description" content="{!! $description !!}">
<meta name="twitter:image" content="{{ $base }}/brand/og.png">
<meta name="theme-color" content="#f6f5f1">
{{-- Not /favicon.ico: that file is served on every store's domain too. --}}
<link rel="icon" href="/brand/favicon.ico" sizes="48x48">
<link rel="icon" href="/brand/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/brand/apple-touch-icon.png">
<script type="application/ld+json">{!! \App\Services\Storefront\Seo::json(['@context' => 'https://schema.org', '@graph' => [$organization, $website]]) !!}</script>
