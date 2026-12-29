@extends('layouts.client')

@section('title', 'Manage Coupons')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-ink">Discount Coupons</h1>
            <p class="text-sm text-muted">Configure promotional discount codes for your customers.</p>
        </div>
        <a href="{{ route('client.coupons.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
            <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add Coupon
        </a>
    </div>

    <!-- Table Card -->
    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-surface">
                    <tr class="text-left text-xs font-semibold text-muted">
                        <th class="px-6 py-4">Coupon Code</th>
                        <th class="px-6 py-4">Discount</th>
                        <th class="px-6 py-4">Used</th>
                        <th class="px-6 py-4">Starts At</th>
                        <th class="px-6 py-4">Ends At</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm text-ink">
                    @forelse($coupons as $coup)
                        <tr class="hover:bg-surface transition-colors">
                            <td class="px-6 py-4 font-mono font-bold text-accent-text">{{ $coup->code }}</td>
                            <td class="px-6 py-4 font-semibold text-ink">
                                {{ $coup->summary() }}
                                @if($coup->min_purchase_amount || $coup->isLimitedToProducts())
                                    <span class="block text-xs font-normal text-muted mt-0.5">{{ collect([
                                        $coup->min_purchase_amount ? 'From ' . \App\Support\Currency::format($coup->min_purchase_amount) : null,
                                        $coup->category_ids !== null ? count($coup->category_ids) . ' ' . Str::plural('category', count($coup->category_ids)) . ' only' : null,
                                        $coup->product_ids !== null ? count($coup->product_ids) . ' ' . Str::plural('product', count($coup->product_ids)) . ' only' : null,
                                    ])->filter()->join(' · ') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-muted whitespace-nowrap">{{ $coup->used_count }}{{ $coup->usage_limit ? " / {$coup->usage_limit}" : '' }}</td>
                            <td class="px-6 py-4 text-muted">{{ $coup->starts_at->format('M d, Y') }}</td>
                            <td class="px-6 py-4">
                                @if($coup->hasEnded())
                                    <span class="text-rose-600 font-semibold flex items-center gap-1">
                                        {{ $coup->ends_at->format('M d, Y') }}
                                        <span class="text-[10px] bg-rose-50 text-rose-800 border border-rose-100 px-1.5 rounded">EXPIRED</span>
                                    </span>
                                @else
                                    <span class="text-ink font-medium">{{ $coup->ends_at->format('M d, Y') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($coup->hasEnded())
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-rose-50 text-rose-800 border border-rose-100">Expired</span>
                                @elseif($coup->isUsedUp())
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-50 text-amber-800 border border-amber-100">Used up</span>
                                @elseif(! $coup->hasStarted())
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-surface text-ink border border-line">Scheduled</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Active</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('client.coupons.edit', $coup) }}" class="inline-flex px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">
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
                            <td colspan="7" class="px-6 py-12 text-center text-muted">No promo coupons created in store yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($coupons->hasPages())
            <div class="px-6 py-4 border-t border-line bg-surface">
                {{ $coupons->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
