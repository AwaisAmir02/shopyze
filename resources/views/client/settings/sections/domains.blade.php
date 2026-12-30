    @php
        use App\Services\Domains\StoreAddress;
        $store = app('tenant');
        $former = $domains->reject(fn ($d) => $d->isCustom() || $d->is_primary || $d->domain === \App\Support\TenantUrl::primaryHost($store));
    @endphp
    <div id="address" class="bg-white border border-line rounded-2xl overflow-hidden p-6 sm:p-8 space-y-4">
        <div>
            <h3 class="text-base font-bold text-ink">Store address</h3>
            <p class="text-xs text-muted">Where shoppers find your store and where you sign in.</p>
        </div>
        @if($isOwner)
            <form action="{{ route('client.settings.address') }}" method="POST" class="space-y-2" onsubmit="return confirm('Change the address of your store? Staff who are signed in have to sign in again.')">
                @csrf
                @method('PUT')
                <label for="slug" class="block text-xs font-semibold text-muted">Address</label>
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex flex-1 min-w-60 max-w-xl">
                        <input type="text" name="slug" id="slug" required minlength="3" maxlength="50" value="{{ old('slug', $store->slug) }}" autocapitalize="none" autocorrect="off" spellcheck="false" aria-describedby="slug-help"
                            class="min-w-0 flex-1 px-3 py-2 border border-field rounded-l-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
                        <span class="inline-flex max-w-[55%] items-center break-all rounded-r-lg border border-l-0 border-field bg-surface px-3 text-sm text-muted">.{{ \App\Support\TenantUrl::centralDomain() }}</span>
                    </div>
                    <button type="submit" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Change</button>
                </div>
                @error('slug')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                <p id="slug-help" class="text-xs text-muted">If you change it, visitors of the old address are led to the new one, and no other store can take it. You can have {{ StoreAddress::MAX_FORMER }} old addresses.</p>
            </form>
        @else
            <p class="text-sm text-ink">{{ \App\Support\TenantUrl::primaryHost($store) }} · only the store owner can change it.</p>
        @endif
        @if($former->isNotEmpty())
            <p class="text-xs text-muted">Old addresses that lead here: <span class="font-mono break-all text-ink">{{ $former->pluck('domain')->implode(', ') }}</span></p>
        @endif
    </div>

    <div id="domains" class="bg-white border border-line rounded-2xl overflow-hidden p-6 sm:p-8 space-y-4">
        <div>
            <h3 class="text-base font-bold text-ink">Your own domain</h3>
            <p class="text-xs text-muted">
                Have a domain, such as mystore.com? Your store can use it once you prove with a DNS record that it is yours, and we have set it up on our server.
            </p>
        </div>
        @if($domains->contains->isCustom())
        <ul class="divide-y divide-line border border-line rounded-xl">
            @foreach($domains->filter->isCustom() as $d)
                <li class="p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                            @if($d->isVerified())
                                <a href="{{ \App\Support\TenantUrl::toHost($d->domain) }}" target="_blank" class="font-semibold font-mono text-sm text-accent-text hover:underline break-all">{{ $d->domain }}</a>
                            @else
                                <span class="font-semibold font-mono text-sm text-ink break-all">{{ $d->domain }}</span>
                            @endif
                            @include('partials.domains.status-badge', ['domain' => $d])
                        </div>
                        @if($isOwner && ! $d->isVerified())
                            <form action="{{ route('client.settings.domains.verify', $d) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 bg-accent hover:bg-accent-hover text-ink text-xs font-bold rounded-xl transition-colors">
                                    {{ $d->last_checked_at ? 'Re-check verification' : 'Verify Domain' }}
                                </button>
                            </form>
                        @endif
                    </div>
                    @if($isOwner)
                        <form action="{{ route('client.settings.domains.destroy', $d) }}" method="POST" class="mt-2" onsubmit="return confirm(@js('Remove ' . $d->domain . '? Your store stops working there.'))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-rose-700 hover:text-rose-900">Remove</button>
                        </form>
                    @endif
                    @if(! $d->isVerified())
                        @if($isOwner)
                            @include('partials.domains.txt-instructions', ['domain' => $d])
                        @else
                            <p class="mt-2 text-xs text-muted">Waiting for the store owner to verify this domain.</p>
                        @endif
                    @endif
                </li>
            @endforeach
        </ul>
        @endif
        @if($isOwner && $store->plan?->custom_domain_allowed)
            <form action="{{ route('client.settings.domains.store') }}" method="POST" class="flex flex-wrap items-end gap-3">
                @csrf
                <div class="flex-1 min-w-60 max-w-xl">
                    <label for="custom_domain" class="block text-xs font-semibold text-muted mb-1">Connect a domain</label>
                    <input type="text" name="custom_domain" id="custom_domain" required maxlength="253" value="{{ old('custom_domain') }}" placeholder="mystore.com" autocapitalize="none" autocorrect="off" spellcheck="false"
                        class="w-full px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
                </div>
                <button type="submit" class="px-4 py-2 bg-white border border-line text-ink text-sm font-semibold rounded-xl hover:bg-surface">Connect</button>
                @error('custom_domain')<p class="w-full text-xs text-rose-600">{{ $message }}</p>@enderror
            </form>
        @elseif($isOwner)
            <p class="text-xs text-muted">Your plan, {{ $store->plan?->name }}, does not include a domain of your own.</p>
        @endif
    </div>
