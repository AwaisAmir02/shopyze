@extends('layouts.client')

@section('title', 'Customers')

@section('content')
<div class="space-y-6">
    @php
        $address = $segment ? ['segment' => $segment->id] : $filters->toArray();
    @endphp
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-ink">{{ $segment ? $segment->name : 'Customers' }}</h1>
            <p class="text-sm text-muted">{{ $segment ? $filters->describe() : 'Everyone who ordered from your store or made an account.' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('client.customers.segments.index') }}" class="px-4 py-2 border border-line bg-white text-ink text-sm font-semibold rounded-lg hover:bg-surface">Segments</a>
            <a href="{{ route('client.customers.export', $address + array_filter(['search' => $search])) }}" class="px-4 py-2 border border-line bg-white text-ink text-sm font-semibold rounded-lg hover:bg-surface">{{ $address || $search !== '' ? 'Export these customers (CSV)' : 'Export CSV' }}</a>
        </div>
    </div>

    @if($segments->isNotEmpty())
        <nav aria-label="Segments" class="flex flex-wrap gap-2">
            @foreach([null, ...$segments] as $s)
                @php
                    $current = $s?->id === $segment?->id && ($s || $filters->isEmpty());
                @endphp
                <a href="{{ route('client.customers.index', $s ? ['segment' => $s->id] : []) }}" @if($current) aria-current="true" @endif
                    class="px-3 py-1.5 text-xs font-semibold rounded-full border {{ $current ? 'bg-ink border-ink text-white' : 'bg-white border-line text-ink hover:border-ink' }}">{{ $s?->name ?? 'All customers' }}</a>
            @endforeach
        </nav>
    @endif

    @php
        $values = $filters->toArray();
        $field = 'block w-full mt-1 px-3 py-2 border border-field rounded-lg text-sm font-normal text-ink bg-white';
    @endphp
    <form action="{{ route('client.customers.index') }}" method="GET" class="bg-white p-4 border border-line rounded-2xl space-y-3">
        <div class="flex flex-col sm:flex-row gap-3">
            <input type="search" name="search" aria-label="Search customers" placeholder="Search by name, email or phone…" value="{{ $search }}"
                class="flex-1 px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
            <button type="submit" class="px-4 py-2 bg-ink hover:bg-ink-soft text-white text-sm font-bold rounded-xl">Apply</button>
            @if($search !== '' || $address)
                <a href="{{ route('client.customers.index') }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface text-center">Reset</a>
            @endif
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 text-xs font-semibold text-muted">
            <label class="col-span-2 lg:col-span-1">Tag
                <select name="tag" class="{{ $field }}">
                    <option value="">Any</option>
                    @foreach($tags->when(isset($values['tag']) && ! $tags->contains(fn ($t) => mb_strtolower($t) === mb_strtolower($values['tag'])), fn ($t) => $t->push($values['tag'])) as $tag)
                        <option value="{{ $tag }}" @selected(mb_strtolower($values['tag'] ?? '') === mb_strtolower($tag))>{{ $tag }}</option>
                    @endforeach
                </select>
            </label>
            <label>Orders at least <input type="number" name="min_orders" min="1" step="1" value="{{ $values['min_orders'] ?? '' }}" class="{{ $field }}"></label>
            <label>Paid at least ({{ \App\Support\Currency::symbol(\App\Support\Currency::current()) }}) <input type="number" name="min_spent" min="0.01" step="0.01" value="{{ $values['min_spent'] ?? '' }}" class="{{ $field }}"></label>
            <label>Ordered from <input type="date" name="from" value="{{ $values['from'] ?? '' }}" class="{{ $field }}"></label>
            <label>Ordered to <input type="date" name="to" value="{{ $values['to'] ?? '' }}" class="{{ $field }}"></label>
        </div>
        <p class="text-xs text-muted">With days chosen, only the orders of those days are counted. Cancelled orders never count.</p>
    </form>

    @if(! $segment && ! $filters->isEmpty())
        <form action="{{ route('client.customers.segments.store') }}" method="POST" class="flex flex-wrap items-center gap-3 p-4 bg-accent-soft border border-accent-line rounded-2xl text-sm text-ink">
            @csrf
            @foreach($values as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
            <span class="flex-1 min-w-56"><strong>{{ $filters->describe() }}</strong> — save these filters to use them again.</span>
            <input type="text" name="name" required maxlength="100" aria-label="Name of the segment" placeholder="Name, e.g. Best customers" value="{{ old('name') }}" class="px-3 py-2 border border-field rounded-lg text-sm bg-white">
            <button type="submit" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save segment</button>
            @error('name')<p class="w-full text-xs text-rose-700 font-semibold">{{ $message }}</p>@enderror
        </form>
    @endif

    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-surface">
                    <tr class="text-left text-xs font-semibold text-muted">
                        <x-portal.sort-th by="name" default="-joined">Customer</x-portal.sort-th>
                        <th class="px-6 py-4">Phone</th>
                        <x-portal.sort-th by="orders" default="-joined" first="desc">Orders</x-portal.sort-th>
                        <th class="px-6 py-4">Last order</th>
                        <x-portal.sort-th by="joined" default="-joined" first="desc">Since</x-portal.sort-th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm text-ink">
                    @forelse($customers as $c)
                        <tr class="hover:bg-surface transition-colors">
                            <td class="px-6 py-4">
                                <a href="{{ route('client.customers.show', $c) }}" class="font-semibold text-ink hover:text-accent-text">{{ $c->name }}</a>
                                <span class="block text-xs text-muted mt-0.5">{{ $c->email }}</span>
                                @if($c->tags)
                                    <span class="mt-1 flex flex-wrap gap-1">
                                        @foreach($c->tagList() as $tag)<a href="{{ route('client.customers.index', ['tag' => $tag]) }}" class="px-2 py-0.5 bg-surface hover:bg-line text-muted text-xs rounded-full">{{ $tag }}</a>@endforeach
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-muted whitespace-nowrap">{{ $c->contactPhone() ?? '—' }}</td>
                            <td class="px-6 py-4 font-semibold">{{ $c->orders_count }}</td>
                            <td class="px-6 py-4 text-muted whitespace-nowrap">{{ $c->latestOrder ? \App\Support\StoreTime::format($c->latestOrder->created_at, null, 'M d, Y') : '—' }}</td>
                            <td class="px-6 py-4 text-muted whitespace-nowrap">{{ $c->created_at?->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('client.customers.show', $c) }}" class="inline-flex px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-muted">{{ $search !== '' || $address ? 'No customers match this.' : 'No customers yet. They appear here after their first order or sign-up.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($customers->hasPages())
            <div class="px-6 py-4 border-t border-line bg-surface">{{ $customers->links() }}</div>
        @endif
    </div>
</div>
@endsection
