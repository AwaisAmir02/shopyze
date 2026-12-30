{{-- The stores of an owner who has more than one, in the head of the sidebar. client-menu.js closes it. --}}
@php($here = app('tenant'))
<details data-store-switcher class="group/stores flex-1 min-w-0">
    <summary class="flex items-center gap-2.5 -mx-2 px-2 py-1.5 rounded-xl cursor-pointer list-none [&::-webkit-details-marker]:hidden hover:bg-white/10 font-heading text-lg font-bold text-white focus-visible:outline-2 focus-visible:outline-accent">
        <span class="shrink-0 p-1.5 bg-accent rounded-lg text-ink">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
        </span>
        <span class="flex-1 min-w-0 truncate">{{ $here->name }}</span>
        <span class="sr-only">Your stores</span>
        <svg class="w-4 h-4 shrink-0 text-white/70" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 9l4-4 4 4M8 15l4 4 4-4"/></svg>
    </summary>
    <div class="absolute z-50 inset-x-3 top-full mt-1 max-h-[70vh] overflow-y-auto rounded-2xl border border-line bg-white p-2 text-sm text-ink shadow-xl">
        <p class="px-3 pt-1 pb-2 text-xs font-bold text-muted">Your stores</p>
        <ul class="space-y-0.5">
            @foreach($organization->tenants()->with('subscriptions')->get() as $store)
                @php($status = ! $store->isOperational() ? 'Not active' : ($store->activeSubscription()->is_trial ? 'Free trial' : 'Active'))
                <li>
                    @if($store->is($here))
                        <p aria-current="true" class="flex items-center gap-2 rounded-xl bg-accent-soft px-3 py-2">
                            <span class="flex-1 min-w-0"><span class="block truncate font-bold">{{ $store->name }}</span><span class="block text-xs text-muted">{{ $status }}</span></span>
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                        </p>
                    @else
                        <form action="{{ route('client.stores.open', $store->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="block w-full rounded-xl px-3 py-2 text-left hover:bg-surface focus-visible:outline-2 focus-visible:outline-accent-deep">
                                <span class="block truncate font-semibold">{{ $store->name }}</span>
                                <span class="block text-xs {{ $store->isOperational() ? 'text-muted' : 'font-semibold text-rose-700' }}">{{ $status }}</span>
                            </button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
        @if($mayAddStore)
            <div class="mt-2 border-t border-line pt-2">
                <a href="{{ route('client.stores.create') }}" class="block rounded-xl px-3 py-2 font-semibold text-accent-text hover:bg-surface">+ Add a store</a>
            </div>
        @endif
    </div>
</details>
