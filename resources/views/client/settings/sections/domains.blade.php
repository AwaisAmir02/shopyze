    <div id="domains" class="bg-white border border-line rounded-2xl overflow-hidden p-6 sm:p-8 space-y-4">
        <div>
            <h3 class="text-base font-bold text-ink">Domains</h3>
            <p class="text-xs text-muted">
                Addresses your store answers on. A custom domain goes live only after you prove you control its DNS
                with the TXT record shown below. To add, change or remove a custom domain, contact platform support.
            </p>
        </div>
        <ul class="divide-y divide-line border border-line rounded-xl">
            @foreach($domains as $d)
                <li class="p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                            @if($d->isVerified())
                                <a href="{{ \App\Support\TenantUrl::toHost($d->domain) }}" target="_blank" class="font-semibold font-mono text-sm text-accent-text hover:underline break-all">{{ $d->domain }}</a>
                            @else
                                <span class="font-semibold font-mono text-sm text-ink break-all">{{ $d->domain }}</span>
                            @endif
                            <span class="text-[10px] bg-surface text-muted px-1.5 rounded">{{ $d->isCustom() ? 'CUSTOM' : 'STORE SUBDOMAIN' }}</span>
                            @include('partials.domains.status-badge', ['domain' => $d])
                        </div>
                        @if($isOwner && $d->isCustom() && ! $d->isVerified())
                            <form action="{{ route('client.settings.domains.verify', $d) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 bg-accent hover:bg-accent-hover text-ink text-xs font-bold rounded-xl transition-colors">
                                    {{ $d->last_checked_at ? 'Re-check verification' : 'Verify Domain' }}
                                </button>
                            </form>
                        @endif
                    </div>
                    @if($d->isCustom() && ! $d->isVerified())
                        @if($isOwner)
                            @include('partials.domains.txt-instructions', ['domain' => $d])
                        @else
                            <p class="mt-2 text-xs text-muted">Waiting for the store owner to verify this domain.</p>
                        @endif
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
