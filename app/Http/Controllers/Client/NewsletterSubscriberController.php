<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Client\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\NewsletterSubscriber;
use App\Support\Csv;
use App\Support\Search;
use Illuminate\Http\Request;

/** Who left their email in the newsletter form of the storefront. */
class NewsletterSubscriberController extends Controller
{
    use ListsRecords;

    public function index(Request $request)
    {
        $search = $this->filterText($request, 'search');

        return view('client.customers.newsletter', [
            'subscribers' => $this->found($search)->latest()->latest('id')->paginate(50)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function export(Request $request)
    {
        $rows = function () use ($request) {
            foreach ($this->found($this->filterText($request, 'search'))->lazyById(500) as $subscriber) {
                yield [$subscriber->email, $subscriber->created_at?->format('Y-m-d'), $subscriber->has_left ? 'No' : 'Yes'];
            }
        };

        return Csv::download('newsletter-' . now()->format('Y-m-d') . '.csv', ['Email', 'Signed up', 'Wants emails'], $rows());
    }

    public function destroy(NewsletterSubscriber $subscriber)
    {
        $subscriber->delete();

        return back()->with('success', "{$subscriber->email} removed.");
    }

    /** has_left: a customer with this email unsubscribed from the store's emails. */
    private function found(string $search)
    {
        return NewsletterSubscriber::when($search !== '', fn ($q) => $q->where('email', 'like', Search::contains($search)))
            ->select('newsletter_subscribers.*')
            ->selectSub(Customer::selectRaw('1')->whereColumn('customers.email', 'newsletter_subscribers.email')->whereNotNull('unsubscribed_at')->limit(1), 'has_left');
    }
}
