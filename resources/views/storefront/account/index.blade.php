@extends('layouts.storefront')

@section('title', __('My Account'))

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white border border-slate-100 p-6 sm:p-8 rounded-3xl shadow-sm">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('Hello, :name!', ['name' => $customer->name]) }}</h1>
            <p class="text-sm text-slate-500">{{ __('Welcome to your personal dashboard. Manage orders and account profile.') }}</p>
            @if($customer->company)<p class="mt-1 text-sm text-slate-700">{{ __('You buy for :company and see its prices.', ['company' => $customer->company->name]) }}{{ $customer->company->paysByInvoice() ? ' ' . __('Payment by invoice: :terms.', ['terms' => $customer->company->terms()]) : '' }}</p>@endif
        </div>
        <form action="{{ route('storefront.logout') }}" method="POST">
            @csrf
            <button type="submit" class="inline-flex px-4 py-2 border border-slate-200 text-slate-700 hover:bg-slate-50 text-sm font-semibold rounded-lg shadow-sm transition-colors">
                {{ __('Sign Out') }}
            </button>
        </form>
    </div>

    @if($subscriptions->isNotEmpty())
        <div id="subscriptions" class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-100">
                <h2 class="font-bold text-slate-900">{{ __('Your Subscriptions') }}</h2>
                <p class="text-xs text-slate-500">{{ __('We email you when it is time to order again. Nothing is charged by itself.') }}</p>
            </div>
            <ul class="divide-y divide-slate-100 text-sm text-slate-700">
                @foreach($subscriptions as $subscription)
                    @php $act = 'font-semibold text-indigo-600 hover:text-indigo-800'; @endphp
                    <li class="px-6 py-4 space-y-3">
                        <p class="font-semibold text-slate-900 break-words">{{ $subscription->label() }} × {{ $subscription->qty }} <span class="block text-xs font-normal text-slate-500">{{ __($subscription->rhythm()) }} · {{ $subscription->paused_at ? __('paused, no reminders') : __('next order :date', ['date' => $subscription->next_on->translatedFormat('M j, Y')]) }}</span></p>
                        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs">
                            <a href="{{ route('storefront.reorder', $subscription->token) }}" class="{{ $act }}">{{ __('Order now') }}</a>
                            @if($subscription->paused_at)
                                <form action="{{ route('storefront.account.subscription.resume', $subscription->id) }}" method="POST">@csrf <button type="submit" class="{{ $act }}">{{ __('Resume') }}</button></form>
                            @else
                                <form action="{{ route('storefront.account.subscription.skip', $subscription->id) }}" method="POST">@csrf <input type="hidden" name="next_on" value="{{ $subscription->next_on->toDateString() }}"><button type="submit" class="{{ $act }}">{{ __('Skip the next order') }}</button></form>
                                <form action="{{ route('storefront.account.subscription.pause', $subscription->id) }}" method="POST">@csrf <button type="submit" class="{{ $act }}">{{ __('Pause') }}</button></form>
                            @endif
                            <a href="{{ route('storefront.subscription.stop', $subscription->token) }}" class="{{ $act }}">{{ __('Cancel') }}</a>
                            @if($subscription->product->repeat_is_flexible)
                                <form action="{{ route('storefront.account.subscription.rhythm', $subscription->id) }}" method="POST" class="flex items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <select name="repeat_months" aria-label="{{ __('How often you order :product', ['product' => $subscription->label()]) }}" class="px-2 py-1 border border-slate-200 rounded-lg bg-white text-slate-900">
                                        @foreach(\App\Models\Product::REPEATS as $months => $label)
                                            <option value="{{ $months }}" @selected($months === $subscription->repeat_months)>{{ __($label) }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="{{ $act }}">{{ __('Change') }}</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Order History -->
    <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100">
            <h2 class="font-bold text-slate-900">{{ __('Your Order History') }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr class="text-start text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="px-6 py-4">{{ __('Order Details') }}</th>
                        <th class="px-6 py-4">{{ __('Status') }}</th>
                        <th class="px-6 py-4">{{ __('Payment') }}</th>
                        <th class="px-6 py-4">{{ __('Total') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm text-slate-700">
                    @forelse($orders as $o)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4">
                                <span class="font-mono font-bold text-indigo-600 block">#{{ $o->order_number }}</span>
                                <span class="text-xs text-slate-400 block mt-0.5">{{ __('Placed :date', ['date' => \App\Support\StoreTime::shown($o->created_at, 'M d, Y')]) }}</span>
                                @if($o->booking)
                                    <span class="text-xs text-slate-600 block mt-0.5">{{ $o->booking->product->name }}: {{ \App\Support\StoreTime::shown($o->booking->starts_at) }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($o->status === 'completed')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">{{ __('Completed') }}</span>
                                @elseif($o->status === 'processing')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-sky-50 text-sky-800 border border-sky-100">{{ __('Processing') }}</span>
                                @elseif($o->status === 'shipped')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-indigo-50 text-indigo-800 border border-indigo-100">{{ __('Shipped') }}</span>
                                @elseif($o->status === 'cancelled')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-rose-50 text-rose-800 border border-rose-100">{{ __('Cancelled') }}</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-50 text-amber-800 border border-amber-100">{{ __('Pending') }}</span>
                                @endif
                                @if($o->tracking_number)
                                    <span class="block text-xs text-slate-500 mt-1.5">{{ __('Tracking: :number', ['number' => $o->tracking_number]) }}</span>
                                @endif
                                @foreach($o->returns as $return)
                                    <span class="block text-xs text-slate-500 mt-1.5">{{ __('Return ' . $return->status) }}{{ $return->refund_amount > 0 ? ': ' . $o->money($return->refund_amount) : '' }}</span>
                                @endforeach
                                @if($o->awaitsOnlinePayment())
                                    <a href="{{ route('storefront.checkout.pay', $o->order_number) }}" class="block text-xs font-semibold text-indigo-600 hover:text-indigo-800 mt-1.5">{{ __('Pay now') }}</a>
                                @endif
                                @if($o->customerMayReturn())
                                    <a href="{{ route('storefront.account.return', $o->id) }}" class="block text-xs font-semibold text-indigo-600 hover:text-indigo-800 mt-1.5">{{ __('Request a return') }}</a>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($o->payment_status === 'paid')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">{{ __('Paid') }}</span>
                                @elseif($o->payment_status === 'failed')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-rose-50 text-rose-800 border border-rose-100">{{ __('Failed') }}</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-50 text-amber-800 border border-amber-100">{{ __('Pending') }}</span>
                                @endif
                                @if($o->due_on)
                                    <span class="block text-xs {{ $o->isOverdue() ? 'text-rose-700 font-semibold' : 'text-slate-500' }} mt-1.5">{{ __('Due :date', ['date' => $o->due_on->translatedFormat('M j, Y')]) }}</span>
                                @endif
                                @if($o->company_name)
                                    <a href="{{ route('storefront.account.invoice', $o->id) }}" class="block text-xs font-semibold text-indigo-600 hover:text-indigo-800 mt-1.5">{{ __('Invoice') }}</a>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-extrabold text-slate-900">{{ $o->money($o->total) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-slate-400">{{ __('You haven\'t placed any purchases yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
