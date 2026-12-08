@extends('layouts.storefront')

@section('title', 'Checkout')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Header -->
    <div class="border-b border-slate-100 pb-4">
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Checkout</h1>
        <p class="mt-1 text-sm text-slate-500 font-medium">Provide shipping credentials and execute payment simulation.</p>
    </div>

    @if ($errors->any())
        <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 text-xs rounded-r-xl">
            <ul class="list-disc pl-4 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        <!-- Form Details -->
        <div class="lg:col-span-2 space-y-6">
            <form action="{{ route('storefront.checkout.place') }}" method="POST" id="checkout-form" class="space-y-6">
                @csrf
                
                <!-- Contact info -->
                <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
                    <h3 class="text-base font-bold text-slate-900 border-b border-slate-50 pb-2">1. Contact Details</h3>
                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-600 mb-1">Email Address</label>
                        <input type="email" name="email" id="email" required placeholder="buyer@domain.com" value="{{ old('email', auth('customer')->check() ? auth('customer')->user()->email : '') }}"
                            class="w-full px-3.5 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        @guest('customer')
                            <p class="text-[10px] text-slate-400 mt-1">Already have an account? <a href="{{ route('storefront.login') }}" class="text-indigo-600 font-semibold hover:underline">Sign in</a> to keep this order in your history.</p>
                        @endguest
                    </div>

                    @guest('customer')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                            <p class="sm:col-span-2 text-xs font-semibold text-slate-600">Create an account <span class="font-normal text-slate-400">(optional): set a password to track this order and check out faster next time.</span></p>
                            <div>
                                <label for="password" class="block text-xs font-semibold text-slate-600 mb-1">Password</label>
                                <input type="password" name="password" id="password" minlength="8" autocomplete="new-password" placeholder="At least 8 characters"
                                    class="w-full px-3.5 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            </div>
                            <div>
                                <label for="password_confirmation" class="block text-xs font-semibold text-slate-600 mb-1">Confirm Password</label>
                                <input type="password" name="password_confirmation" id="password_confirmation" minlength="8" autocomplete="new-password"
                                    class="w-full px-3.5 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            </div>
                        </div>
                    @endguest
                </div>

                <!-- Shipping Destination -->
                <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
                    <h3 class="text-base font-bold text-slate-900 border-b border-slate-50 pb-2">2. Shipping Address</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="name" class="block text-xs font-semibold text-slate-600 mb-1">Full Name</label>
                            <input type="text" name="name" id="name" required placeholder="e.g. John Doe" value="{{ old('name', auth('customer')->check() ? auth('customer')->user()->name : '') }}"
                                class="w-full px-3.5 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address" class="block text-xs font-semibold text-slate-600 mb-1">Street Address</label>
                            <input type="text" name="address" id="address" required placeholder="123 Shop Lane, Apt 4B" value="{{ old('address') }}"
                                class="w-full px-3.5 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label for="country_code" class="block text-xs font-semibold text-slate-600 mb-1">Country ISO Code (2 Letters)</label>
                            <input type="text" name="country_code" id="country_code" required placeholder="US" max="2" value="{{ old('country_code', 'US') }}"
                                class="w-full px-3.5 py-2 border border-slate-200 rounded-lg text-xs uppercase text-center font-mono focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            <span class="text-[10px] text-slate-400 mt-1 block">Taxes calculated dynamically based on Country ISO (e.g. US, AU).</span>
                        </div>
                    </div>
                </div>

                <!-- Shipping Options -->
                <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
                    <h3 class="text-base font-bold text-slate-900 border-b border-slate-50 pb-2">3. Shipping Service</h3>
                    <div class="space-y-3">
                        @forelse($shippingMethods as $method)
                            <label class="flex items-center gap-3 p-4 bg-slate-50 border border-slate-200 rounded-2xl cursor-pointer hover:border-indigo-500 transition-colors">
                                <input type="radio" name="shipping_method_id" value="{{ $method->id }}" required {{ $loop->first ? 'checked' : '' }}
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-slate-350">
                                <div class="flex-1 flex items-center justify-between text-xs">
                                    <div>
                                        <span class="font-bold text-slate-800 block">{{ $method->name }}</span>
                                        <span class="text-[10px] text-slate-400 block mt-0.5">Est. Delivery: {{ $method->estimated_days }}</span>
                                    </div>
                                    <span class="font-black text-slate-950 text-sm">${{ number_format($method->cost, 2) }}</span>
                                </div>
                            </label>
                        @empty
                            <p class="text-xs text-slate-400 py-4 text-center">No shipping configurations registered. Please setup shipping options first.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Payment & Submit -->
                <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-50 pb-2">
                        <h3 class="text-base font-bold text-slate-900">4. Payment Details</h3>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-yellow-50 text-yellow-700 text-[10px] font-bold rounded border border-yellow-250">
                            Payment Simulation
                        </span>
                    </div>

                    <p class="text-xs text-slate-500">Your order will process instantly. Enter any mock values below.</p>
                    
                    <div class="space-y-4 p-4 bg-slate-50 border border-slate-150 rounded-2xl">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[9px] font-bold text-slate-450 uppercase mb-1">Credit Card Number</label>
                                <input type="text" required placeholder="4242 4242 4242 4242" value="4242424242424242" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white font-mono">
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[9px] font-bold text-slate-455 uppercase mb-1">Expiry</label>
                                    <input type="text" required placeholder="MM/YY" value="12/29" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white text-center font-mono">
                                </div>
                                <div>
                                    <label class="block text-[9px] font-bold text-slate-455 uppercase mb-1">CVC</label>
                                    <input type="text" required placeholder="CVC" value="123" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white text-center font-mono">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4">
                        <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-lg shadow-indigo-100 hover:shadow-indigo-200 transition-all text-sm flex items-center justify-center gap-1.5 transform hover:-translate-y-0.5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            Place Order & Simulate Checkout
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Checkout Summary & Promo -->
        <div class="space-y-6">
            <!-- Promo Coupon Input -->
            <div class="bg-white border border-slate-100 rounded-3xl shadow-sm p-6 space-y-4">
                <h3 class="font-bold text-slate-900 text-sm">Have a Promo Coupon?</h3>
                
                @if($couponSession)
                    <div class="p-3 bg-emerald-50 border border-emerald-150 rounded-xl flex items-center justify-between text-xs font-bold text-emerald-800">
                        <span class="uppercase tracking-wider">Applied: {{ $couponSession['code'] }}</span>
                        <form action="{{ route('storefront.checkout.coupon.remove') }}" method="POST">
                            @csrf
                            <button type="submit" class="text-rose-600 hover:underline">Remove</button>
                        </form>
                    </div>
                @else
                    <form action="{{ route('storefront.checkout.coupon') }}" method="POST" class="flex gap-2">
                        @csrf
                        <input type="text" name="coupon_code" placeholder="e.g. WELCOME10" required
                            class="flex-1 px-3 py-2 border border-slate-200 rounded-lg text-xs uppercase focus:outline-none font-mono">
                        <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-lg text-xs transition-colors">
                            Apply
                        </button>
                    </form>
                @endif
            </div>

            <!-- Items & calculations -->
            <div class="bg-white border border-slate-100 rounded-3xl shadow-sm p-6 space-y-4">
                <h3 class="font-bold text-slate-900 text-sm pb-2 border-b border-slate-100">Order Items</h3>
                <div class="divide-y divide-slate-100 max-h-64 overflow-y-auto pr-1">
                    @foreach($cart as $item)
                        <div class="py-3 flex items-center gap-3 text-xs">
                            <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" class="w-10 h-10 object-cover rounded-lg border border-slate-100 shrink-0">
                            <div class="flex-1 min-w-0">
                                <span class="font-bold text-slate-800 block truncate">{{ $item['name'] }}</span>
                                @if($item['variant_name'])
                                    <span class="text-indigo-600 font-semibold block text-[10px] uppercase tracking-wider mt-0.5">{{ $item['variant_name'] }}</span>
                                @endif
                                <span class="text-slate-400 block mt-0.5">Qty: {{ $item['qty'] }}</span>
                            </div>
                            <span class="font-black text-slate-950">${{ number_format($item['price'] * $item['qty'], 2) }}</span>
                        </div>
                    @endforeach
                </div>

                <!-- Totals -->
                <div class="border-t border-slate-150 pt-4 space-y-2.5 text-xs text-slate-650">
                    <div class="flex justify-between">
                        <span>Subtotal:</span>
                        <span class="font-bold text-slate-950">${{ number_format($subtotal, 2) }}</span>
                    </div>
                    @if($couponDiscount > 0)
                        <div class="flex justify-between text-emerald-600 font-bold">
                            <span>Coupon Discount:</span>
                            <span>-${{ number_format($couponDiscount, 2) }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <span>Regional Taxes:</span>
                        <span class="font-bold text-slate-950">Calculated on checkout</span>
                    </div>
                    <div class="flex justify-between text-sm font-black text-slate-900 border-t border-slate-100 pt-3">
                        <span>Estimated Total:</span>
                        <span class="text-indigo-650" id="total-display">${{ number_format(max(0, $subtotal - $couponDiscount), 2) }}*</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
