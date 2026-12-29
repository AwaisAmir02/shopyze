@extends('layouts.admin')

@section('title', 'Subscription Plans')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Subscription Plans</h1>
            <p class="text-sm text-slate-500">Configure pricing, features, and product limits for the SaaS tiers.</p>
        </div>
        <a href="{{ route('admin.plans.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
            <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Create Plan
        </a>
    </div>

    <!-- Free trial -->
    <form action="{{ route('admin.plans.trial') }}" method="POST" class="bg-white border border-slate-100 rounded-2xl shadow-sm p-6 flex flex-wrap items-end gap-4">
        @csrf
        @method('PUT')
        <div class="flex-1 min-w-56">
            <h2 class="text-base font-bold text-slate-900">Free trial</h2>
            <p class="text-sm text-slate-500">How long a new signup can use its store before paying. Trials already running keep their end date.</p>
        </div>
        <div>
            <label for="trial_days" class="block text-sm font-semibold text-slate-700">Days</label>
            <input type="number" name="trial_days" id="trial_days" min="1" max="365" required value="{{ old('trial_days', $trialDays) }}"
                class="mt-1 w-24 px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
        </div>
        <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">Save</button>
        @error('trial_days')
            <p role="alert" class="w-full text-sm font-medium text-rose-700">{{ $message }}</p>
        @enderror
    </form>

    <!-- Plans Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @forelse($plans as $p)
            <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden flex flex-col justify-between hover:shadow-md transition-shadow">
                <div class="p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-slate-900">{{ $p->name }}</h3>
                        <span class="text-xs bg-slate-100 text-slate-600 px-2.5 py-1 rounded-full font-semibold uppercase tracking-wider">{{ $p->billing_cycle }}</span>
                    </div>
                    <div class="flex items-baseline text-slate-900">
                        <span class="text-3xl font-extrabold tracking-tight">${{ number_format($p->price, 2) }}</span>
                        <span class="ml-1 text-sm font-semibold text-slate-400">/{{ $p->period() }}</span>
                    </div>
                    <p class="text-sm font-semibold {{ $p->price_pkr === null ? 'text-amber-700' : 'text-slate-600' }}">{{ $p->prices()['PKR'] ?? 'No PKR price yet: the website shows only USD' }}</p>
                    <div class="pt-4 border-t border-slate-100 space-y-3">
                        <div class="flex items-center gap-2 text-xs font-semibold text-slate-600 bg-slate-50 p-2 rounded-lg border border-slate-100">
                            <svg class="w-5 h-5 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                            <span>Max Products: {{ $p->max_products }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-semibold text-slate-600 bg-slate-50 p-2 rounded-lg border border-slate-100">
                            @if($p->custom_domain_allowed)
                                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span>Custom Domain Allowed</span>
                            @else
                                <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span>Subdomain Only</span>
                            @endif
                        </div>
                    </div>

                    @if($p->features)
                        <ul class="space-y-2.5 text-sm text-slate-500 pt-2">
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
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
                    <a href="{{ route('admin.plans.edit', $p) }}" class="px-3 py-1.5 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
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
            <div class="col-span-full py-12 text-center text-slate-400 bg-white border border-slate-100 rounded-2xl shadow-sm">
                No system plans created yet.
            </div>
        @endforelse
    </div>
</div>
@endsection
