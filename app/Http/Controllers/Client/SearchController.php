<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Client\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;

/** The search box of the top bar: products, orders and customers at once, as far as this person may see them. */
class SearchController extends Controller
{
    use ListsRecords;

    private const PER_GROUP = 5;

    /** The whole page, or with ?list only the results (resources/js/admin-search.js). */
    public function __invoke(Request $request)
    {
        $text = $this->filterText($request, 'q');
        $groups = [];
        $me = $request->user('client');
        if (mb_strlen($text) >= 2) {
            $groups = array_filter([
                ! $me->mayUse('orders') ? null : $this->group('Orders', 'client.orders.index', $text, Order::search($text)->with('customer:id,name')->latest('id'),
                    fn ($o) => [route('client.orders.show', $o), $o->order_number, collect([$o->customer?->name, ucfirst($o->status), $o->money($o->total)])->filter()->join(' · ')]),
                ! $me->mayUse('products') ? null : $this->group('Products', 'client.products.index', $text, Product::search($text)->orderBy('name'),
                    fn ($p) => [route('client.products.edit', $p), $p->name, collect([$p->sku, $p->status === 'active' ? null : 'Inactive'])->filter()->join(' · ')]),
                ! $me->mayUse('customers') ? null : $this->group('Customers', 'client.customers.index', $text, Customer::search($text)->orderBy('name'),
                    fn ($c) => [route('client.customers.show', $c), $c->name, collect([$c->email, $c->phone])->filter()->join(' · ')]),
            ]);
        }

        return view($request->has('list') ? 'client.search.results' : 'client.search.index', ['text' => $text, 'groups' => $groups]);
    }

    private function group(string $title, string $route, string $text, $query, \Closure $line): ?array
    {
        $found = $query->limit(self::PER_GROUP + 1)->get();

        return $found->isEmpty() ? null : [
            'title' => $title,
            'lines' => $found->take(self::PER_GROUP)->map($line)->all(),
            'more' => $found->count() > self::PER_GROUP ? route($route, ['search' => $text]) : null,
        ];
    }
}
