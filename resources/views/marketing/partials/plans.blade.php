{{-- The plan cards: price, the limits the app enforces, then the extra lines typed on the super admin's Plans screen. --}}
<div class="grid gap-5 md:grid-cols-3">
    @forelse ($plans as $plan)
        <div class="flex flex-col rounded-2xl border border-line bg-white p-7">
            <h3 class="text-xl font-bold">{{ $plan->name }}</h3>
            @foreach ($plan->prices() as $price)
                @if ($loop->first)
                    <p class="mt-4"><span class="font-heading text-4xl font-extrabold">{{ $price }}</span> <span class="text-muted">per {{ $plan->period() }}</span></p>
                @else
                    <p class="mt-1 font-semibold text-muted">or {{ $price }} per {{ $plan->period() }}</p>
                @endif
            @endforeach
            <ul class="mt-6 flex-1 space-y-3 border-t border-line pt-6 text-[0.9375rem]">
                @foreach ([
                    'Up to ' . number_format($plan->max_products) . ' products',
                    $plan->custom_domain_allowed ? 'Your own domain, or a free GetShopyze address' : 'A free GetShopyze address',
                    'All the store tools',
                    ...($plan->features ?? []),
                ] as $item)
                    <li class="flex gap-3">
                        <svg class="mt-1 h-4 w-4 shrink-0 text-accent-text" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                        {{ $item }}
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('signup', $plan) }}" class="btn btn-primary mt-8" aria-label="Start your free trial on the {{ $plan->name }}">Start free trial</a>
        </div>
    @empty
        <p class="text-center text-muted md:col-span-3">Plans are being updated. Please check back soon.</p>
    @endforelse
</div>
