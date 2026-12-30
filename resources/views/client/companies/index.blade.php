@extends('layouts.client')

@section('title', 'Companies')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-ink">Companies</h1>
        <p class="text-sm text-muted">Businesses that buy from you at their own prices, and pay by invoice if you allow it.</p>
    </div>
    @include('client.partials.form-errors')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 bg-white border border-line rounded-2xl overflow-hidden min-w-0">
            <form method="GET" class="p-4 border-b border-line">
                <input type="search" name="search" value="{{ $search }}" aria-label="Find a company" placeholder="Find a company…" class="w-full px-3 py-2 border border-field rounded-lg text-sm">
            </form>
            <div class="divide-y divide-line">
                @forelse($companies as $company)
                    <a href="{{ route('client.companies.show', $company) }}" class="px-5 py-4 flex flex-wrap items-center justify-between gap-3 hover:bg-surface">
                        <span class="min-w-0">
                            <span class="block font-bold text-ink break-words">{{ $company->name }}</span>
                            <span class="block text-xs text-muted">{{ $company->terms() }} · {{ $company->customers_count }} {{ Str::plural('customer', $company->customers_count) }} · {{ $company->prices_count }} own {{ Str::plural('price', $company->prices_count) }}</span>
                        </span>
                        @if($company->unpaid > 0)<span class="text-sm font-semibold text-ink whitespace-nowrap">{{ \App\Support\Currency::format($company->unpaid) }} to pay</span>@endif
                    </a>
                @empty
                    <p class="px-6 py-12 text-center text-sm text-muted">{{ $search === '' ? 'No companies yet.' : 'No company has this name.' }}</p>
                @endforelse
            </div>
            @if($companies->hasPages())<div class="px-6 py-4 border-t border-line bg-surface">{{ $companies->links() }}</div>@endif
        </div>
        <form action="{{ route('client.companies.store') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 space-y-4">
            @csrf
            <h2 class="font-bold text-ink">Add a company</h2>
            @include('client.companies.fields', ['company' => null])
            <button type="submit" class="w-full py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Add company</button>
        </form>
    </div>
</div>
@endsection
