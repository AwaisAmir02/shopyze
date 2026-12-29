<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Client\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Support\Currency;
use Illuminate\Http\Request;

/** The store's shoppers (whoever ordered or made an account), and a note about each. */
class CustomerController extends Controller
{
    use ListsRecords;

    private const SORTS = ['name' => 'name', 'orders' => 'orders_count', 'joined' => 'created_at'];

    public function index(Request $request)
    {
        $search = $this->filterText($request, 'search');

        $query = Customer::withCount('orders')->with('latestOrder')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', $this->contains($search))
                ->orWhere('email', 'like', $this->contains($search))->orWhere('phone', 'like', $this->contains($search))
                // Checkout writes the phone number into the address.
                ->orWhereHas('orders', fn ($q) => $q->where('shipping_address', 'like', '%Phone: ' . substr($this->contains($search), 1)))));

        return view('client.customers.index', [
            'customers' => $this->applySort($query, $request, self::SORTS, '-joined')->paginate(15)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function show(Customer $customer)
    {
        // Paid orders only, per currency: a store may have changed its currency.
        $paid = $customer->orders()->where('payment_status', 'paid')->where('status', '!=', 'cancelled')
            ->selectRaw('currency_code, SUM(total) as total')->groupBy('currency_code')->toBase()->pluck('total', 'currency_code');

        return view('client.customers.show', [
            'customer' => $customer,
            'orders' => $customer->orders()->withCount('items')->latest()->latest('id')->paginate(10),
            'wishlist' => $customer->wishlists()->with('product.images')->latest()->limit(24)->get()->filter->product,
            'paid' => $paid->map(fn ($total, $currency) => Currency::format($total, $currency ?: Currency::current()))->join(' + ') ?: Currency::format(0),
        ]);
    }

    /** Only the note: the rest is the customer's own to change. */
    public function update(Request $request, Customer $customer)
    {
        $customer->update($request->validate(['note' => 'nullable|string|max:5000']));

        return redirect()->route('client.customers.show', $customer)->with('success', 'Note saved.');
    }
}
