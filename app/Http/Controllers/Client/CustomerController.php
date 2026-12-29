<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Client\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerSegment;
use App\Models\Order;
use App\Services\Customers\CustomerFilters;
use App\Support\Csv;
use App\Support\Currency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The store's shoppers (whoever ordered or made an account), with the store's own note and tags. */
class CustomerController extends Controller
{
    use ListsRecords;

    private const SORTS = ['name' => 'name', 'orders' => 'orders_count', 'joined' => 'created_at'];

    public function index(Request $request)
    {
        [$filters, $segment] = $this->filters($request);
        $search = $this->filterText($request, 'search');
        $query = $this->filtered($filters, $search)->withCount('orders')->with('latestOrder');

        return view('client.customers.index', [
            'customers' => $this->applySort($query, $request, self::SORTS, '-joined')->paginate(15)->withQueryString(),
            'search' => $search,
            'filters' => $filters,
            'segment' => $segment,
            'segments' => CustomerSegment::orderBy('name')->get(),
            'tags' => Customer::usedTags(),
        ]);
    }

    /** The customers of the list, or of a segment, as a CSV file. */
    public function export(Request $request)
    {
        [$filters, $segment] = $this->filters($request);
        $query = $this->filtered($filters, $this->filterText($request, 'search'))->with('latestOrder')
            ->withCount(['orders' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->withSum(['orders as paid' => fn ($q) => $q->where('status', '!=', 'cancelled')->where('payment_status', 'paid')
                ->where(fn ($q) => $q->where('currency_code', Currency::current())->orWhereNull('currency_code'))], DB::raw(Order::MONEY_SQL));

        $rows = function () use ($query) {
            foreach ($query->lazyById(200) as $customer) {
                yield [
                    $customer->name, $customer->email, $customer->contactPhone(), $customer->tags, $customer->orders_count,
                    number_format((float) $customer->paid, 2, '.', ''), $customer->latestOrder?->created_at->format('Y-m-d'), $customer->created_at?->format('Y-m-d'),
                ];
            }
        };

        return Csv::download(($segment ? Str::slug($segment->name) ?: 'segment' : 'customers') . '-' . now()->format('Y-m-d') . '.csv',
            ['Name', 'Email', 'Phone', 'Tags', 'Orders', 'Paid (' . Currency::current() . ')', 'Last order', 'Customer since'], $rows());
    }

    /** @return array{0: CustomerFilters, 1: ?CustomerSegment} those of ?segment=1, else the ones in the address */
    private function filters(Request $request): array
    {
        $segment = ctype_digit($id = $this->filterText($request, 'segment')) ? CustomerSegment::findOrFail($id) : null;

        return [$segment ? $segment->filters() : CustomerFilters::from($request->query()), $segment];
    }

    private function filtered(CustomerFilters $filters, string $search): Builder
    {
        return $filters->customers()->when($search !== '', fn ($q) => $q->search($search));
    }

    public function show(Customer $customer)
    {
        // Paid orders only, per currency: a store may have changed its currency.
        $paid = $customer->orders()->where('payment_status', 'paid')->where('status', '!=', 'cancelled')
            ->selectRaw('currency_code, SUM(' . Order::MONEY_SQL . ') as total')->groupBy('currency_code')->toBase()->pluck('total', 'currency_code');

        return view('client.customers.show', [
            'customer' => $customer,
            'orders' => $customer->orders()->withCount('items')->latest()->latest('id')->paginate(10),
            'wishlist' => $customer->wishlists()->with('product.images')->latest()->limit(24)->get()->filter->product,
            'tags' => Customer::usedTags(),
            'paid' => $paid->map(fn ($total, $currency) => Currency::format($total, $currency ?: Currency::current()))->join(' + ') ?: Currency::format(0),
        ]);
    }

    /** Only the store's own words: the rest is the customer's to change. */
    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate(['note' => 'nullable|string|max:5000', 'tags' => Customer::tagRules()]);
        if (array_key_exists('tags', $data)) {
            $data['tags'] = Customer::cleanTags($data['tags']);
        }
        $customer->update($data);

        return redirect()->route('client.customers.show', $customer)->with('success', 'Saved.');
    }
}
