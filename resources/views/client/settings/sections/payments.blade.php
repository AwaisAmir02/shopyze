@php
    use App\Services\Orders\OnlinePayments;
    $keys = app('tenant')->payment_keys ?? [];
    $isSetUp = OnlinePayments::isSetUp(app('tenant'));
    $field = 'mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm font-mono';
    $saved = fn (string $key) => ! empty($keys[$key]) ? 'Saved, ends in ' . substr($keys[$key], -4) . '. Leave empty to keep it.' : '';
@endphp
<div class="space-y-6">
    @include('client.partials.form-errors')
    <div class="bg-white border border-line rounded-2xl p-6 space-y-3">
        <h2 class="font-bold text-ink">Payments</h2>
        <p class="text-sm text-muted">Cash on delivery is always on. With an account at <a href="https://getsafepay.com" target="_blank" rel="noopener" class="font-semibold text-accent-text hover:text-ink">Safepay</a> shoppers can also pay online at checkout, and the money goes straight to your Safepay account.</p>
        <p class="text-sm font-semibold text-ink">Online payment is {{ ! $isSetUp ? 'off' : ($keys['environment'] === 'production' ? 'on' : 'in test mode: only you and your staff see it at checkout, while signed in here') }}.</p>
    </div>

    @if($isOwner)
        <form action="{{ route('client.settings.payments') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 space-y-5">
            @csrf
            @method('PUT')
            <h2 class="font-bold text-ink">Your Safepay keys</h2>
            <div>
                <label for="environment" class="block text-sm font-semibold text-ink">Kind of keys</label>
                <select name="environment" id="environment" class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white">
                    <option value="sandbox" @selected(old('environment', $keys['environment'] ?? '') === 'sandbox')>Sandbox: test cards only, nobody is charged</option>
                    <option value="production" @selected(old('environment', $keys['environment'] ?? '') === 'production')>Live: real payments</option>
                </select>
            </div>
            @foreach(['api_key' => ['Public key', 'In Safepay: Developers → API. It starts with sec_.'], 'secret_key' => ['Secret key', 'On the same page. We keep it encrypted and never show it again.'], 'webhook_secret' => ['Webhook shared secret', 'In Safepay: Developers → Endpoints. Add the address below, then choose "View shared secret".']] as $key => [$label, $help])
                <div>
                    <label for="{{ $key }}" class="block text-sm font-semibold text-ink">{{ $label }}</label>
                    <input type="{{ $key === 'api_key' ? 'text' : 'password' }}" name="{{ $key }}" id="{{ $key }}" maxlength="500" autocomplete="off" placeholder="{{ $saved($key) }}" class="{{ $field }}">
                    <p class="mt-1 text-xs text-muted">{{ $help }}</p>
                </div>
            @endforeach
            <div>
                <label for="webhook" class="block text-sm font-semibold text-ink">Webhook address</label>
                <input id="webhook" readonly value="{{ \App\Support\TenantUrl::toHost(\App\Support\TenantUrl::centralDomain(), 'webhooks/stores/' . app('tenant')->id . '/payments') }}" class="{{ $field }} bg-surface" onfocus="this.select()">
                <p class="mt-1 text-xs text-muted">Add it in Safepay as an endpoint for the 2.0.0 events payment.succeeded, payment.failed, payment.refunded, void.succeeded and authorization.reversed.</p>
            </div>
            <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save keys</button>
        </form>
        @if($keys)
            <form action="{{ route('client.settings.payments.remove') }}" method="POST" onsubmit="return confirm('Remove the keys? Shoppers can then only pay in cash, and payments still on their way are not noticed.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-sm font-semibold text-rose-700 hover:text-rose-900">Turn online payment off and remove the keys</button>
            </form>
        @endif
    @else
        <p class="text-sm text-muted">Only the store owner can change this.</p>
    @endif
</div>
