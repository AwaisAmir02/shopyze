@extends('marketing.layout')

@section('title', 'Subscription Plans & Comparison Matrix')

@section('content')
<section class="py-16 bg-white px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="text-center max-w-3xl mx-auto mb-16 space-y-4">
            <h1 class="text-4xl sm:text-5xl font-extrabold text-slate-900 tracking-tight">Simple, Transparent Pricing</h1>
            <p class="text-lg text-slate-500">Pick a plan to get started. Scale up anytime your catalog grows.</p>
        </div>

        <!-- Plans Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-16">
            @forelse($plans as $plan)
                <div class="bg-slate-50 border border-slate-100 rounded-3xl p-8 flex flex-col justify-between hover:border-slate-200 transition-all">
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-xl font-bold text-slate-900">{{ $plan->name }}</h3>
                            <div class="mt-4 flex items-baseline">
                                <span class="text-4xl font-extrabold text-slate-900">${{ number_format($plan->price, 0) }}</span>
                                <span class="ml-1 text-sm text-slate-400">/{{ $plan->billing_cycle }}</span>
                            </div>
                        </div>

                        <ul class="space-y-3.5 border-t border-slate-200 pt-6">
                            <li class="flex items-center gap-2.5 text-sm text-slate-600">
                                <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                Max Products Limit: <strong class="text-slate-900">{{ $plan->max_products }}</strong>
                            </li>
                            <li class="flex items-center gap-2.5 text-sm text-slate-600">
                                <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                Custom Domain Hookup: <strong class="text-slate-900">{{ $plan->custom_domain_allowed ? 'Included' : 'Excluded' }}</strong>
                            </li>
                            @if(is_array($plan->features))
                                @foreach($plan->features as $feature)
                                    <li class="flex items-center gap-2.5 text-sm text-slate-600">
                                        <svg class="w-4 h-4 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                        {{ $feature }}
                                    </li>
                                @endforeach
                            @endif
                        </ul>
                    </div>

                    <div class="mt-8">
                        <a href="{{ route('signup', $plan) }}" class="block w-full py-3.5 px-4 text-center text-sm font-bold rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white shadow-lg shadow-indigo-100 transition-colors">
                            Choose {{ $plan->name }}
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-3 text-center py-12 text-slate-400">No subscription plans found. Please seed the database.</div>
            @endforelse
        </div>
    </div>
</section>
@endsection
