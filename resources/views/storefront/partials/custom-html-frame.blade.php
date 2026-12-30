<!DOCTYPE html>
<html lang="{{ \App\Support\StoreLanguage::current() }}" dir="{{ \App\Support\StoreLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<base target="_top">
@foreach($theme->fontUrls() as $url)
<link href="{!! $url !!}" rel="stylesheet">
@endforeach
<style>:root { --accent-color: {{ $theme->color('accent_color') }}; } body { margin: 0; color: {{ $textColor ?? $theme->color('text_color') }}; font-family: {{ $theme->fontFamily() }}; line-height: 1.6; overflow-wrap: break-word; } img { max-width: 100%; height: auto; } a { color: var(--accent-color); }</style>
<style>{{ \App\Support\StoreCode::css($css) }}</style>
<script>
(function () {
    // Tells the page how tall this is (resources/js/custom-html.js); the page asks once it listens.
    var send = function () { parent.postMessage({ customHtmlHeight: Math.ceil(document.documentElement.getBoundingClientRect().height) }, '*'); };
    addEventListener('message', send);
    new ResizeObserver(send).observe(document.documentElement);
})();
</script>
</head>
<body>
{!! $html !!}
</body>
</html>
