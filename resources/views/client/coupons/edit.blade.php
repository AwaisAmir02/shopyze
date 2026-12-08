@extends('layouts.client')

@section('title', 'Edit Coupon')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <!-- Header -->
    <div>
        <a href="{{ route('client.coupons.index') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-600 transition-colors flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Coupons
        </a>
        <h1 class="text-2xl font-bold text-slate-900">Edit Coupon: {{ $coupon->code }}</h1>
        <p class="text-sm text-slate-500">Update promotional discount configurations and expiry dates.</p>
    </div>

    <!-- Form Card -->
    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden p-6 sm:p-8">
        <form action="{{ route('client.coupons.update', $coupon) }}" method="POST" class="space-y-6">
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
                <!-- Code -->
                <div class="sm:col-span-2">
                    <label for="code" class="block text-sm font-semibold text-slate-700">Coupon Code</label>
                    <input type="text" name="code" id="code" required value="{{ old('code', $coupon->code) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm uppercase">
                </div>

                <!-- Discount Type -->
                <div>
                    <label for="discount_type" class="block text-sm font-semibold text-slate-700">Discount Type</label>
                    <select name="discount_type" id="discount_type" required
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm bg-white">
                        <option value="percentage" {{ old('discount_type', $coupon->discount_type) === 'percentage' ? 'selected' : '' }}>Percentage Discount (%)</option>
                        <option value="fixed" {{ old('discount_type', $coupon->discount_type) === 'fixed' ? 'selected' : '' }}>Fixed Amount Discount ({{ \App\Support\Currency::symbol(\App\Support\Currency::current()) }})</option>
                    </select>
                </div>

                <!-- Value -->
                <div>
                    <label for="value" class="block text-sm font-semibold text-slate-700">Discount Value</label>
                    <input type="number" step="0.01" name="value" id="value" required value="{{ old('value', $coupon->value) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                <!-- Starts At Date -->
                <div>
                    <label for="starts_at" class="block text-sm font-semibold text-slate-700">Starts Active Date</label>
                    <input type="date" name="starts_at" id="starts_at" required value="{{ old('starts_at', $coupon->starts_at->format('Y-m-d')) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                <!-- Ends At Date -->
                <div>
                    <label for="ends_at" class="block text-sm font-semibold text-slate-700">Ends Expiration Date</label>
                    <input type="date" name="ends_at" id="ends_at" required value="{{ old('ends_at', $coupon->ends_at->format('Y-m-d')) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('client.coupons.index') }}" class="px-4 py-2 border border-slate-200 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-50 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
