@extends('layouts.client')

@section('title', 'Add a Store')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-ink">Add a store</h1>
        <p class="text-sm text-muted">One more store, with its own address, products, orders and staff. You sign in to it with the same email and password.</p>
    </div>

    @if($discount > 0)
        <p class="rounded-2xl border border-accent-line bg-accent-soft p-5 text-sm text-ink"><strong>{{ $discount }}% off this store's plan</strong>, for as long as you keep it next to your first one.</p>
    @endif

    <form action="{{ route('client.stores.store') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-6">
        @csrf
        <div>
            <label for="store_name" class="block text-sm font-semibold text-ink">Store name</label>
            <input type="text" name="store_name" id="store_name" required maxlength="255" value="{{ old('store_name') }}" aria-describedby="store_name_help @error('store_name') store_name_error @enderror"
                class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm">
            @error('store_name')<p id="store_name_error" role="alert" class="mt-1 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
            <p id="store_name_help" class="mt-1 text-xs text-muted">We make its address from the name. You can change the address later.</p>
        </div>

        <fieldset>
            <legend class="text-sm font-semibold text-ink">Plan</legend>
            <p class="mt-1 text-xs text-muted">Free for {{ $trialDays }} {{ Str::plural('day', $trialDays) }}, then the price below. We don't charge you automatically.</p>
            <div class="mt-3 space-y-3">
                @foreach($plans as $plan)
                    <label class="flex items-start gap-3 rounded-xl border border-line p-4 cursor-pointer hover:bg-surface has-checked:border-accent-deep has-checked:bg-accent-soft">
                        <input type="radio" name="plan_id" value="{{ $plan->id }}" required @checked((int) old('plan_id') === $plan->id) class="mt-1 accent-accent-deep">
                        <span class="flex-1 min-w-0">
                            <span class="block text-sm font-bold text-ink">{{ $plan->name }}</span>
                            <span class="block text-xs text-muted">Up to {{ number_format($plan->max_products) }} products{{ $plan->custom_domain_allowed ? ', a domain of your own' : '' }}</span>
                        </span>
                        <span class="text-right text-sm">
                            @if($discount > 0)
                                <s class="block text-xs text-muted"><span class="sr-only">Normal price: </span>{{ implode(' / ', $plan->prices()) }}</s>
                            @endif
                            <strong class="block text-ink">{{ implode(' / ', $plan->prices($discount)) }}</strong>
                            <span class="block text-xs text-muted">per {{ $plan->period() }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('plan_id')<p role="alert" class="mt-2 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
        </fieldset>

        <div class="pt-6 border-t border-line flex items-center justify-end gap-3">
            <a href="{{ route('client.dashboard') }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface transition-colors">Cancel</a>
            <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">Add store</button>
        </div>
    </form>
</div>
@endsection
