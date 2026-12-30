@extends('layouts.admin')

@section('title', 'Subscription Plans')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-ink">Subscription Plans</h1>
            <p class="text-sm text-muted">Configure pricing, features, and product limits for the SaaS tiers.</p>
        </div>
        <a href="{{ route('admin.plans.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
            <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Create Plan
        </a>
    </div>

    <!-- Free trial -->
    <form action="{{ route('admin.plans.trial') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 flex flex-wrap items-end gap-4">
        @csrf
        @method('PUT')
        <div class="flex-1 min-w-56">
            <h2 class="text-base font-bold text-ink">Free trial</h2>
            <p class="text-sm text-muted">How long a new signup can use its store before paying. Trials already running keep their end date.</p>
        </div>
        <div>
            <label for="trial_days" class="block text-sm font-semibold text-ink">Days</label>
            <input type="number" name="trial_days" id="trial_days" min="1" max="365" required value="{{ old('trial_days', $trialDays) }}"
                class="mt-1 w-24 px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep text-sm">
        </div>
        <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">Save</button>
        @error('trial_days')
            <p role="alert" class="w-full text-sm font-medium text-rose-700">{{ $message }}</p>
        @enderror
    </form>

    <!-- Discount for extra stores -->
    <form action="{{ route('admin.plans.extra-store-discount') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 flex flex-wrap items-end gap-4">
        @csrf
        @method('PUT')
        <div class="flex-1 min-w-56">
            <h2 class="text-base font-bold text-ink">Discount for extra stores</h2>
            <p class="text-sm text-muted">What an owner pays less for each store after their first. Stores that are there already keep the discount they started with.</p>
        </div>
        <div>
            <label for="extra_store_discount" class="block text-sm font-semibold text-ink">Percent</label>
            <input type="number" name="extra_store_discount" id="extra_store_discount" min="0" max="100" required value="{{ old('extra_store_discount', $extraStoreDiscount) }}"
                class="mt-1 w-24 px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep text-sm">
        </div>
        <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">Save</button>
        @error('extra_store_discount')
            <p role="alert" class="w-full text-sm font-medium text-rose-700">{{ $message }}</p>
        @enderror
    </form>

    <!-- Plans Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @forelse($plans as $p)
            <div class="bg-white border border-line rounded-2xl overflow-hidden flex flex-col justify-between hover: transition-shadow">
                <div class="p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-ink">{{ $p->name }}</h3>
                        <span class="text-xs bg-surface text-muted px-2.5 py-1 rounded-full font-semibold">{{ ucfirst($p->billing_cycle) }}</span>
                    </div>
                    <div class="flex items-baseline text-ink">
                        <span class="text-3xl font-extrabold tracking-tight">${{ number_format($p->price, 2) }}</span>
                        <span class="ml-1 text-sm font-semibold text-muted">/{{ $p->period() }}</span>
                    </div>
                    <p class="text-sm font-semibold {{ $p->price_pkr === null ? 'text-amber-700' : 'text-muted' }}">{{ $p->prices()['PKR'] ?? 'No PKR price yet: the website shows only USD' }}</p>
                    <div class="pt-4 border-t border-line space-y-3">
                        <div class="flex items-center gap-2 text-xs font-semibold text-muted bg-surface p-2 rounded-lg border border-line">
                            <svg class="w-5 h-5 text-accent-text shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                            <span>Max Products: {{ $p->max_products }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-semibold text-muted bg-surface p-2 rounded-lg border border-line">
                            @if($p->custom_domain_allowed)
                                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span>Custom Domain Allowed</span>
                            @else
                                <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span>Subdomain Only</span>
                            @endif
                        </div>
                        @if($p->allows_extra_stores)
                            <div class="flex items-center gap-2 text-xs font-semibold text-muted bg-surface p-2 rounded-lg border border-line">
                                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span>Owner Can Add More Stores</span>
                            </div>
                        @endif
                    </div>

                    @if($p->features)
                        <ul class="space-y-2.5 text-sm text-muted pt-2">
                            @foreach($p->features as $f)
                                <li class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                    <span class="truncate">{{ $f }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <!-- Card Footer Actions -->
                <div class="px-6 py-4 bg-surface border-t border-line flex items-center justify-end gap-2">
                    <a href="{{ route('admin.plans.edit', $p) }}" class="px-3 py-1.5 bg-line hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">
                        Edit
                    </a>
                    <form action="{{ route('admin.plans.destroy', $p) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this plan?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg transition-colors">
                            Delete
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center text-muted bg-white border border-line rounded-2xl">
                No system plans created yet.
            </div>
        @endforelse
    </div>
</div>
@endsection
