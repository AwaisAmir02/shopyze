@foreach([
    'meta_pixel_id' => ['Meta Pixel ID', '1234567890123456', 'For Facebook and Instagram ads. In Meta Events Manager, choose your pixel under Data sources: the ID is below its name.'],
    'google_analytics_id' => ['Google Analytics measurement ID', 'G-ABCDE12345', 'In Google Analytics, open Admin → Data streams and choose your store: the measurement ID starts with “G-”.'],
    'tiktok_pixel_id' => ['TikTok Pixel ID', 'C4ABCDEFGHIJ12345678', 'In TikTok Ads Manager, open Events Manager and choose your pixel: the ID is below its name.'],
] as $setting => [$label, $example, $help])
    <div>
        <label for="{{ $setting }}" class="block text-sm font-semibold text-slate-700">{{ $label }}</label>
        <input type="text" name="{{ $setting }}" id="{{ $setting }}" value="{{ old($setting, $settings[$setting]) }}" placeholder="{{ $example }}" autocomplete="off" spellcheck="false"
            class="mt-1 w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        <p class="mt-1 text-xs text-slate-500">{{ $help }}</p>
    </div>
@endforeach
<div class="p-4 bg-slate-50 rounded-lg text-xs text-slate-600 space-y-2">
    <p>Each service you fill in is told about page views, products added to the cart and orders. An order counts when it is placed, before you collect the cash. Leave a box empty to leave that service out.</p>
    <p>These services use cookies and learn about your visitors. Say so in your store's privacy policy. Some countries, such as those of the European Union, also require visitors to agree first: this plugin doesn't ask them.</p>
</div>
