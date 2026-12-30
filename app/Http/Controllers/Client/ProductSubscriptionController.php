<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Client\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ProductSubscription;
use App\Support\Search;
use Illuminate\Http\Request;

/** Customers who are reminded to order a product again. */
class ProductSubscriptionController extends Controller
{
    use ListsRecords;

    public function index(Request $request)
    {
        $search = $this->filterText($request, 'search');
        $status = $this->filterText($request, 'status') === 'ended' ? 'ended' : 'active';

        return view('client.orders.subscriptions', [
            'subscriptions' => ProductSubscription::with('customer', 'product', 'variant', 'lastOrder')
                ->when($status === 'active', fn ($q) => $q->active(), fn ($q) => $q->whereNotIn('id', ProductSubscription::active()->select('id')))
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->whereRelation('product', 'name', 'like', Search::contains($search))
                    ->orWhereHas('customer', fn ($q) => $q->whereAny(['name', 'email'], 'like', Search::contains($search)))))
                ->orderBy('next_on')->orderBy('id')->paginate(20)->withQueryString(),
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function destroy(ProductSubscription $subscription)
    {
        $subscription->cancel();
        ActivityLog::log('product_subscription.cancelled', "Cancelled the subscription of {$subscription->customer->name} to {$subscription->label()}", $subscription);

        return back()->with('success', "{$subscription->customer->name} gets no more reminders for {$subscription->label()}.");
    }
}
