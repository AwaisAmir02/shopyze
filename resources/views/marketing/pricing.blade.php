@extends('marketing.layout')

@section('title', 'Pricing and Plans | GetShopyze')
@section('description', 'See what each GetShopyze plan costs, how many products it includes and whether you can use your own domain, then choose the one that fits your store.')

@section('content')
<section class="py-16 bg-white px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="text-center max-w-3xl mx-auto mb-16 space-y-4">
            <h1 class="text-4xl sm:text-5xl font-extrabold text-ink tracking-tight">Simple, Transparent Pricing</h1>
            <p class="text-lg text-muted">Pick a plan to get started. Scale up anytime your catalog grows.</p>
        </div>

        <!-- Plans Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-16">
            @forelse($plans as $plan)
                <div class="bg-surface border border-line rounded-3xl p-8 flex flex-col justify-between hover:border-line transition-all">
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-xl font-bold text-ink">{{ $plan->name }}</h3>
                            <div class="mt-4 flex items-baseline">
                                <span class="text-4xl font-extrabold text-ink">${{ number_format($plan->price, 0) }}</span>
                                <span class="ml-1 text-sm text-muted">/{{ $plan->billing_cycle }}</span>
                            </div>
                        </div>

                        <ul class="space-y-3.5 border-t border-line pt-6">
                            <li class="flex items-center gap-2.5 text-sm text-muted">
                                <svg class="w-4 h-4 text-accent-text shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                Max Products Limit: <strong class="text-ink">{{ $plan->max_products }}</strong>
                            </li>
                            <li class="flex items-center gap-2.5 text-sm text-muted">
                                <svg class="w-4 h-4 text-accent-text shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                Custom Domain Hookup: <strong class="text-ink">{{ $plan->custom_domain_allowed ? 'Included' : 'Excluded' }}</strong>
                            </li>
                            @if(is_array($plan->features))
                                @foreach($plan->features as $feature)
                                    <li class="flex items-center gap-2.5 text-sm text-muted">
                                        <svg class="w-4 h-4 text-accent-text shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                        {{ $feature }}
                                    </li>
                                @endforeach
                            @endif
                        </ul>
                    </div>

                    <div class="mt-8">
                        <a href="{{ route('signup', $plan) }}" class="block w-full py-3.5 px-4 text-center text-sm font-bold rounded-xl bg-accent hover:bg-[#ff8059] text-ink transition-colors">
                            Choose {{ $plan->name }}
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-3 text-center py-12 text-muted">Plans are being updated. Please check back soon.</div>
            @endforelse
        </div>
    </div>
</section>
@endsection
