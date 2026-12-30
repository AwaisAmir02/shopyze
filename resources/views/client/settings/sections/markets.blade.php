@php
    use App\Support\Currency;
    $markets = \App\Models\Market::orderBy('name')->get();
@endphp
<div class="space-y-6">
    <div class="bg-white border border-line rounded-2xl p-6 flex flex-wrap items-start justify-between gap-4">
        <div class="flex-1 min-w-64 space-y-1">
            <h2 class="font-bold text-ink">Markets</h2>
            <p class="text-sm text-muted">Sell to some countries in another currency, or with other delivery options. The country an order goes to decides. Every other country pays in {{ Currency::current() }}, with the options under Shipping.</p>
            <p class="text-sm text-muted">Orders you make yourself, sales in person and appointments stay in {{ Currency::current() }}. Customs and import duty are not worked out.</p>
        </div>
        @if($isOwner)
            <a href="{{ route('client.settings.markets.create') }}" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Add market</a>
        @endif
    </div>
    <div class="bg-white border border-line rounded-2xl divide-y divide-line">
        @forelse($markets as $market)
            <div class="p-5 flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-bold text-ink break-words">{{ $market->name }} <span class="ml-1 px-2 py-0.5 bg-surface border border-line text-xs font-semibold rounded-full">{{ $market->currency_code }}</span></p>
                    <p class="text-xs text-muted break-words">{{ $market->countryNames() }}</p>
                    <p class="text-xs text-muted break-words">{{ collect($market->delivery)->map(fn ($row) => $row['name'] . ' ' . Currency::format($row['cost'], $market->currency_code))->join(' · ') }}</p>
                    @unless($market->isUsable())
                        <p class="mt-1 text-xs font-semibold text-rose-600">Off: {{ $market->currency_code }} has no rate. Until you <a href="{{ route('client.settings.index') }}#currencies" class="underline">enter one</a>, these countries pay in {{ Currency::current() }}.</p>
                    @endunless
                </div>
                @if($isOwner)
                    <div class="flex gap-2">
                        <a href="{{ route('client.settings.markets.edit', $market) }}" class="px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg">Edit</a>
                        <form action="{{ route('client.settings.markets.destroy', $market) }}" method="POST" onsubmit="return confirm('Remove this market? Its countries then get your own currency and delivery options.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg">Remove</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <p class="p-8 text-center text-sm text-muted">No markets yet. Everybody pays in {{ Currency::current() }}.</p>
        @endforelse
    </div>
</div>
