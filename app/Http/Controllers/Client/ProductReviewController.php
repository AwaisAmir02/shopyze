<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Client\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ProductReview;
use App\Support\Search;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** What customers say of the products they bought: the store decides which ones shoppers see. */
class ProductReviewController extends Controller
{
    use ListsRecords;

    public function index(Request $request)
    {
        $search = $this->filterText($request, 'search');
        $status = $this->filterText($request, 'status');
        $status = isset(ProductReview::STATUSES[$status]) ? $status : '';

        return view('client.products.reviews', [
            'reviews' => ProductReview::with('product', 'customer', 'order')
                ->when($status !== '', fn ($q) => $q->where('status', $status))
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->whereAny(['name', 'body'], 'like', Search::contains($search))->orWhereRelation('product', 'name', 'like', Search::contains($search))))
                ->orderByRaw('status = ? DESC', [ProductReview::PENDING])->latest()->latest('id')->paginate(20)->withQueryString(),
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function update(Request $request, ProductReview $review)
    {
        $data = $request->validate(['status' => ['required', Rule::in([ProductReview::APPROVED, ProductReview::HIDDEN])]]);
        $review->update($data);

        return back()->with('success', $review->status === ProductReview::APPROVED ? 'Shoppers see this review now.' : 'Shoppers do not see this review.');
    }

    public function destroy(ProductReview $review)
    {
        $review->delete();
        ActivityLog::log('review.deleted', "Deleted the review of {$review->product->name} by {$review->name}");

        return back()->with('success', 'Review deleted.');
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'ask' => 'nullable|boolean',
            'review_request_days' => 'exclude_unless:ask,1|required|integer|between:1,90',
        ], [], ['review_request_days' => 'days']);
        app('tenant')->update(['review_request_days' => $data['review_request_days'] ?? null, 'auto_approve_reviews' => $request->boolean('auto_approve_reviews')]);
        ActivityLog::log('settings.reviews', 'Changed how reviews are asked for and approved', app('tenant'));

        return redirect()->route('client.reviews.index')->with('success', 'Saved.');
    }
}
