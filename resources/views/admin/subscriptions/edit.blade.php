@extends('layouts.admin')

@section('title', 'Manage Subscription')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <!-- Header -->
    <div>
        <a href="{{ route('admin.subscriptions.index') }}" class="text-xs font-semibold text-muted hover:text-muted transition-colors flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Subscriptions
        </a>
        <h1 class="text-2xl font-bold text-ink">Manage Subscription for: {{ $subscription->tenant->name }}</h1>
        <p class="text-sm text-muted">Edit billing tier, adjust expiration dates, or suspend access.</p>
    </div>

    <!-- Form Card -->
    <div class="bg-white border border-line rounded-2xl overflow-hidden p-6 sm:p-8">
        <form action="{{ route('admin.subscriptions.update', $subscription) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 text-sm rounded-r-md">
                    <ul class="list-disc pl-4 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <!-- Current Tier -->
                <div>
                    <label for="plan_id" class="block text-sm font-semibold text-ink">Billing Tier</label>
                    <select name="plan_id" id="plan_id" required
                        class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm bg-white">
                        @foreach($plans as $p)
                            <option value="{{ $p->id }}" {{ old('plan_id', $subscription->plan_id) == $p->id ? 'selected' : '' }}>
                                {{ $p->name }} ({{ implode(' / ', $p->prices($subscription->discount_percent)) }} per {{ $p->period() }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Status -->
                <div>
                    <label for="status" class="block text-sm font-semibold text-ink">Subscription Status</label>
                    <select name="status" id="status" required
                        class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm bg-white">
                        <option value="active" {{ old('status', $subscription->status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="suspended" {{ old('status', $subscription->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="expired" {{ old('status', $subscription->status) === 'expired' ? 'selected' : '' }}>Expired</option>
                    </select>
                </div>

                <!-- Trial or paid -->
                <div>
                    <label for="is_trial" class="block text-sm font-semibold text-ink">Type</label>
                    <select name="is_trial" id="is_trial" required aria-describedby="is_trial_help"
                        class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm bg-white">
                        <option value="1" @selected((int) old('is_trial', $subscription->is_trial) === 1)>Free trial</option>
                        <option value="0" @selected((int) old('is_trial', $subscription->is_trial) === 0)>Paid plan</option>
                    </select>
                    <p id="is_trial_help" class="mt-1 text-xs text-muted">When a store has paid: choose Paid plan, set the status to Active, move the expiry date and fill in the payment below.</p>
                </div>

                <!-- Ends At Date -->
                <div>
                    <label for="ends_at" class="block text-sm font-semibold text-ink">Expires At Date</label>
                    <input type="date" name="ends_at" id="ends_at" required value="{{ old('ends_at', $subscription->ends_at->format('Y-m-d')) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm">
                </div>
            </div>

            <!-- What the store paid -->
            <fieldset class="pt-6 border-t border-line">
                <legend class="sr-only">Payment received</legend>
                <h2 class="text-sm font-bold text-ink">Payment received (optional)</h2>
                <p class="mt-1 text-xs text-muted">Fill this in only when the store has paid. It goes on the Invoices screen, the store's own billing page and your revenue.</p>
                <p class="mt-3 rounded-xl border border-accent-line bg-accent-soft p-4 text-sm text-ink">To receive for {{ $subscription->plan->name }}: <strong>{{ implode(' or ', $subscription->prices()) }}</strong> per {{ $subscription->plan->period() }}.
                    @if($subscription->discount_percent)
                        That is {{ $subscription->discount_percent }}% off {{ implode(' or ', $subscription->plan->prices()) }}, the discount for an extra store. The prices in Billing Tier have it too.
                    @endif
                </p>
                <div class="mt-4 grid grid-cols-1 gap-6 sm:grid-cols-3">
                    <div>
                        <label for="paid_amount" class="block text-sm font-semibold text-ink">Amount</label>
                        <input type="number" name="paid_amount" id="paid_amount" min="0.01" step="0.01" value="{{ old('paid_amount') }}" class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm bg-white">
                    </div>
                    <div>
                        <label for="paid_currency" class="block text-sm font-semibold text-ink">Currency</label>
                        <select name="paid_currency" id="paid_currency" class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm bg-white">
                            @foreach(\App\Support\Currency::CURRENCIES as $code => $currency)
                                <option value="{{ $code }}" @selected(old('paid_currency', 'PKR') === $code)>{{ $currency['name'] }} ({{ $currency['symbol'] }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="paid_reference" class="block text-sm font-semibold text-ink">Reference</label>
                        <input type="text" name="paid_reference" id="paid_reference" maxlength="255" value="{{ old('paid_reference') }}" placeholder="Bank transfer number" class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm bg-white">
                    </div>
                </div>
            </fieldset>

            <!-- Submit Buttons -->
            <div class="pt-6 border-t border-line flex items-center justify-end gap-3">
                <a href="{{ route('admin.subscriptions.index') }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
