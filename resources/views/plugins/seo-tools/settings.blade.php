<div>
    <label for="share_image" class="block text-sm font-semibold text-slate-700">Default share image</label>
    @include('client.partials.media-field', ['name' => 'share_image', 'id' => 'share_image', 'value' => old('share_image', $settings['share_image']), 'class' => 'mt-1', 'inputClass' => 'px-3 py-2 border border-slate-200 rounded-lg text-sm'])
    <p class="mt-1 text-xs text-slate-500">Shown when a page without an image of its own is shared, on WhatsApp or Facebook for example. Without one, your logo is used. A wide picture works best: 1200 × 630.</p>
</div>
<div>
    <label for="google_verification" class="block text-sm font-semibold text-slate-700">Google Search Console</label>
    <input type="text" name="google_verification" id="google_verification" value="{{ old('google_verification', $settings['google_verification']) }}" autocomplete="off" spellcheck="false"
        class="mt-1 w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <p class="mt-1 text-xs text-slate-500">In Search Console, add your store's address and choose “HTML tag”. Paste the tag here, save, then press Verify there.</p>
</div>
<div>
    <label for="bing_verification" class="block text-sm font-semibold text-slate-700">Bing Webmaster Tools</label>
    <input type="text" name="bing_verification" id="bing_verification" value="{{ old('bing_verification', $settings['bing_verification']) }}" autocomplete="off" spellcheck="false"
        class="mt-1 w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <p class="mt-1 text-xs text-slate-500">In Bing Webmaster Tools, add your store's address and choose “HTML Meta Tag”. Paste the tag here, save, then press Verify there.</p>
</div>
<p class="text-xs text-slate-500">Leave a verification box empty to remove its tag. Keep this plugin on after verifying: Google and Bing check the tag again from time to time.</p>
