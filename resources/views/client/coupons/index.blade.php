@extends('layouts.client')

@section('title', 'Manage Coupons')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Discount Coupons</h1>
            <p class="text-sm text-slate-500">Configure promotional discount codes for your customers.</p>
        </div>
        <a href="{{ route('client.coupons.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
            <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add Coupon
        </a>
    </div>

    <!-- Table Card -->
    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr class="text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="px-6 py-4">Coupon Code</th>
                        <th class="px-6 py-4">Discount</th>
                        <th class="px-6 py-4">Starts At</th>
                        <th class="px-6 py-4">Ends At</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm text-slate-700">
                    @forelse($coupons as $coup)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4 font-mono font-bold text-indigo-600 uppercase tracking-wider">{{ $coup->code }}</td>
                            <td class="px-6 py-4 font-semibold text-slate-800">
                                @if($coup->discount_type === 'percentage')
                                    {{ number_format($coup->value, 0) }}% Off
                                @else
                                    ${{ number_format($coup->value, 2) }} Off
                                @endif
                            </td>
                            <td class="px-6 py-4 text-slate-500">{{ $coup->starts_at->format('M d, Y') }}</td>
                            <td class="px-6 py-4">
                                @if($coup->ends_at->isPast())
                                    <span class="text-rose-600 font-semibold flex items-center gap-1">
                                        {{ $coup->ends_at->format('M d, Y') }}
                                        <span class="text-[10px] bg-rose-50 text-rose-800 border border-rose-100 px-1.5 rounded">EXPIRED</span>
                                    </span>
                                @else
                                    <span class="text-slate-700 font-medium">{{ $coup->ends_at->format('M d, Y') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($coup->ends_at->isPast())
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-rose-50 text-rose-800 border border-rose-100">Expired</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Active</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('client.coupons.edit', $coup) }}" class="inline-flex px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
                                    Edit
                                </a>
                                <form action="{{ route('client.coupons.destroy', $coup) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to remove this coupon code?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg transition-colors">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">No promo coupons created in store yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($coupons->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50">
                {{ $coupons->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
