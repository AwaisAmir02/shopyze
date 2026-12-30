<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Client\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\Orders\OrderWriter;
use App\Support\Currency;
use App\Support\Search;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Businesses that buy at their own prices, and pay by invoice. */
class CompanyController extends Controller
{
    use ListsRecords;

    public function index(Request $request)
    {
        $search = $this->filterText($request, 'search');

        return view('client.companies.index', [
            'companies' => Company::when($search !== '', fn ($q) => $q->where('name', 'like', Search::contains($search)))
                ->withCount('customers', 'prices')->withSum(['orders as unpaid' => fn ($q) => $q->unpaidInvoice()->inStoreCurrency()], DB::raw(Order::STORE_MONEY_SQL))
                ->orderBy('name')->paginate(20)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function store(Request $request)
    {
        $company = Company::create($this->fields($request));
        ActivityLog::log('company.created', "Added the company {$company->name}", $company);

        return redirect()->route('client.companies.show', $company)->with('success', "{$company->name} added. Now add its customers and prices.");
    }

    public function show(Company $company)
    {
        return view('client.companies.show', [
            'company' => $company,
            'customers' => $company->customers()->orderBy('name')->get(),
            'prices' => $company->prices()->with('product')->get()->filter->product->sortBy([fn ($a, $b) => strnatcasecmp($a->product->name, $b->product->name) ?: $a->min_qty <=> $b->min_qty]),
            'products' => Product::orderBy('name')->get(['id', 'name', 'sku', 'price']),
            'orders' => $company->orders()->latest()->latest('id')->paginate(10),
        ]);
    }

    public function update(Request $request, Company $company)
    {
        $company->update($this->fields($request));

        return $this->back($company, 'Saved. New terms count for orders from now on.');
    }

    /** Its customers stay, and pay the store's prices again. Its orders keep its name and due date. */
    public function destroy(Company $company)
    {
        $company->delete();
        ActivityLog::log('company.deleted', "Removed the company {$company->name}");

        return redirect()->route('client.companies.index')->with('success', "{$company->name} removed. Its customers now see your own prices.");
    }

    /** By email, whether or not they bought here before. */
    public function addCustomer(Request $request, Company $company)
    {
        $data = $request->validate(['email' => 'required|email|max:255', 'name' => 'nullable|string|max:255'], ['email.required' => 'Enter the email of the customer.']);
        $customer = Customer::where('email', strtolower($data['email']))->first();
        if (! $customer && empty($data['name'])) {
            return back()->withInput()->withErrors(['name' => 'We do not know this email yet. Enter a name too, to add a new customer.']);
        }
        if ($customer?->company && ! $customer->company->is($company)) {
            return back()->withInput()->withErrors(['email' => "{$customer->name} buys for {$customer->company->name} already. Take them out there first."]);
        }
        $customer ??= OrderWriter::customer($data['email'], $data['name']);
        $customer->forceFill(['company_id' => $company->id])->save();
        ActivityLog::log('company.customer_added', "{$customer->name} now buys for {$company->name}", $company);

        return $this->back($company, "{$customer->name} added." . ($customer->wasRecentlyCreated ? ' They choose a password with "Forgot your password?" on your sign-in page.' : ''));
    }

    public function removeCustomer(Company $company, int $customer)
    {
        $customer = $company->customers()->findOrFail($customer);
        $customer->forceFill(['company_id' => null])->save();
        ActivityLog::log('company.customer_removed', "{$customer->name} no longer buys for {$company->name}", $company);

        return $this->back($company, "{$customer->name} now sees your own prices.");
    }

    public function savePrice(Request $request, Company $company)
    {
        $data = $request->validate(['product_id' => ['required', TenantRule::exists('products')], 'price' => 'required|numeric|min:0|max:99999999.99', 'min_qty' => 'nullable|integer|min:1|max:1000000'], [], ['product_id' => 'product', 'min_qty' => 'quantity']);
        $price = $company->prices()->updateOrCreate(['product_id' => $data['product_id'], 'min_qty' => $data['min_qty'] ?? 1], ['price' => $data['price']]);

        return $this->back($company, "{$company->name} now pays " . Currency::format($price->price) . " for {$price->product->name}" . ($price->min_qty > 1 ? " from {$price->min_qty} pieces on." : '.'), '#prices');
    }

    public function removePrice(Company $company, int $price)
    {
        $price = $company->prices()->findOrFail($price);
        $price->delete();

        return $this->back($company, "Removed. {$company->name} pays what is left here for {$price->product?->name}, or else your own price.", '#prices');
    }

    private function back(Company $company, string $message, string $to = '')
    {
        return redirect()->to(route('client.companies.show', $company) . $to)->with('success', $message);
    }

    private function fields(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'payment_terms' => ['required', Rule::in(array_keys(Company::TERMS))],
            'note' => 'nullable|string|max:5000',
        ]);
    }
}
