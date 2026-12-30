@extends('layouts.client')

@section('title', 'Reviews')

@php $store = app('tenant'); @endphp

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-ink">Reviews</h1>
        <p class="text-sm text-muted">What customers say of the products they bought. Only who ordered a product can review it, with the link in an email. Shoppers see the ones you approve on the product's page.</p>
    </div>
    @include('client.partials.form-errors')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 space-y-4 min-w-0">
            <form method="GET" class="flex flex-wrap gap-3">
                <input type="search" name="search" value="{{ $search }}" aria-label="Find a review" placeholder="Product, name or text…" class="flex-1 min-w-48 px-3 py-2 border border-field rounded-lg text-sm bg-white">
                <select name="status" aria-label="Which reviews" class="px-3 py-2 border border-field rounded-lg text-sm bg-white">
                    <option value="">All</option>
                    @foreach(\App\Models\ProductReview::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-4 py-2 bg-white border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Show</button>
            </form>
            <div class="bg-white border border-line rounded-2xl divide-y divide-line">
                @forelse($reviews as $review)
                    <article class="p-5 space-y-2">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <x-storefront.stars :rating="$review->rating" />
                            <a href="{{ route('client.products.edit', $review->product) }}" class="min-w-0 text-sm font-bold text-ink hover:text-accent-text break-words">{{ $review->product->name }}</a>
                            <span class="px-2 py-0.5 text-xs font-semibold rounded-full border {{ ['pending' => 'bg-amber-50 text-amber-800 border-amber-100', 'approved' => 'bg-emerald-50 text-emerald-800 border-emerald-100', 'hidden' => 'bg-surface text-muted border-line'][$review->status] }}">{{ \App\Models\ProductReview::STATUSES[$review->status] }}</span>
                        </div>
                        @if($review->body)<p class="text-sm text-ink whitespace-pre-line break-words">{{ $review->body }}</p>@endif
                        <p class="text-xs text-muted break-words">{{ $review->name }}{{ $review->customer ? " ({$review->customer->email})" : '' }} · {{ $review->created_at->format('M j, Y') }}{{ $review->order ? " · order #{$review->order->order_number}" : '' }}</p>
                        <div class="flex flex-wrap gap-2 pt-1">
                            @foreach(['approved' => 'Approve', 'hidden' => 'Hide'] as $value => $label)
                                @continue($review->status === $value)
                                <form action="{{ route('client.reviews.update', $review) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" name="status" value="{{ $value }}" class="px-3 py-1.5 text-ink text-xs font-bold rounded-lg {{ $value === 'approved' ? 'bg-accent hover:bg-accent-hover' : 'bg-surface hover:bg-line' }}">{{ $label }}</button>
                                </form>
                            @endforeach
                            <form action="{{ route('client.reviews.destroy', $review) }}" method="POST" onsubmit="return confirm('Delete this review for good?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg">Delete</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="px-6 py-12 text-center text-sm text-muted">{{ $search !== '' || $status !== '' ? 'Nothing found.' : 'No reviews yet.' }}</p>
                @endforelse
                @if($reviews->hasPages())<div class="px-6 py-4 bg-surface">{{ $reviews->links() }}</div>@endif
            </div>
        </div>
        <form action="{{ route('client.reviews.settings') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 space-y-4">
            @csrf
            @method('PUT')
            <h2 class="font-bold text-ink">Asking for reviews</h2>
            <label class="flex items-start gap-2.5 text-sm font-medium text-ink">
                <input type="checkbox" name="ask" value="1" @checked($errors->any() ? old('ask') : $store->review_request_days) class="mt-0.5 h-4 w-4">
                <span>Email customers and ask for a review <span class="block text-xs font-normal text-muted">Once for each order, not to customers who unsubscribed or returned something.</span></span>
            </label>
            <label data-show-when="ask=1" class="block text-sm font-semibold text-muted">Days after the order is completed
                <input type="number" name="review_request_days" min="1" max="90" required value="{{ old('review_request_days', $store->review_request_days ?? 7) }}" class="mt-1 block w-28 px-3 py-2 border border-field rounded-lg text-sm font-normal text-ink">
            </label>
            <label class="flex items-start gap-2.5 text-sm font-medium text-ink">
                <input type="checkbox" name="auto_approve_reviews" value="1" @checked($errors->any() ? old('auto_approve_reviews') : $store->auto_approve_reviews) class="mt-0.5 h-4 w-4">
                <span>Show new reviews at once <span class="block text-xs font-normal text-muted">Otherwise you approve each one first.</span></span>
            </label>
            <button type="submit" class="w-full py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save</button>
        </form>
    </div>
</div>
@endsection
