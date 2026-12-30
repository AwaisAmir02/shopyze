@php $events = (array) old('events', old('_token') ? [] : $settings['events']); @endphp
<div>
    <label for="url" class="block text-sm font-semibold text-ink">Address</label>
    <input type="url" name="url" id="url" required maxlength="500" value="{{ old('url', $settings['url']) }}" placeholder="https://example.com/webhooks" autocomplete="off" spellcheck="false"
        class="mt-1 w-full px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
    <p class="mt-1 text-xs text-muted">We send each event there as a POST request with JSON. <a href="{{ \App\Support\TenantUrl::toHost(\App\Support\TenantUrl::centralDomain(), route('marketing.developers', absolute: false)) }}" target="_blank" rel="noopener" class="font-semibold text-accent-text underline">What is in it, for your developer</a></p>
</div>
<fieldset class="space-y-2">
    <legend class="text-sm font-semibold text-ink mb-1">Send when</legend>
    @foreach(\App\Plugins\StoreEvent::NAMES as $event => $label)
        <label class="flex flex-wrap items-center gap-2 text-sm text-ink"><input type="checkbox" name="events[]" value="{{ $event }}" @checked(in_array($event, $events, true)) class="accent-accent-deep"> {{ $label }} <code class="text-xs text-muted">{{ $event }}</code></label>
    @endforeach
</fieldset>
<div>
    <span class="block text-sm font-semibold text-ink">Secret</span>
    @if($settings['secret'])
        <details class="mt-1 text-sm">
            <summary class="cursor-pointer text-accent-text font-semibold">Show it</summary>
            <code class="block mt-2 p-3 bg-surface rounded-lg text-xs text-ink break-all">{{ \Illuminate\Support\Facades\Crypt::decryptString($settings['secret']) }}</code>
        </details>
        <label class="mt-2 flex items-center gap-2 text-sm text-ink"><input type="checkbox" name="secret" value="new" class="accent-accent-deep"> Make a new one when I save. The old one stops working at once.</label>
    @else
        <p class="mt-1 text-xs text-muted">Made when you save.</p>
    @endif
    <p class="mt-1 text-xs text-muted">Every request is signed with it, so that your software can check that it really comes from your store.</p>
</div>
<div class="p-4 bg-surface rounded-lg text-xs text-muted space-y-2">
    <p>Names, email addresses, phone numbers and delivery addresses of your customers are part of what is sent. Give only an address that is yours or that you trust, and say so in your store's privacy policy.</p>
    <p>An order that is paid online is sent as placed once it is paid.</p>
</div>
