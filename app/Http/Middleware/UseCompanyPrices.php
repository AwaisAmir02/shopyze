<?php

namespace App\Http\Middleware;

use App\Services\Checkout\Bag;
use App\Services\Companies\CompanyPrices;
use Closure;
use Illuminate\Http\Request;

/** Shoppers of a company see and pay its prices, for as long as they are signed in. */
class UseCompanyPrices
{
    /** Session key: the company whose prices are in the bag. */
    private const PRICED_FOR = 'cart_company';

    public function handle(Request $request, Closure $next)
    {
        $company = auth('customer')->user()?->company;
        CompanyPrices::use($company);
        try {
            // Signed in or out since, or taken out of the company: the bag follows.
            if ($request->session()->get(self::PRICED_FOR) !== $company?->id) {
                $request->session()->put(self::PRICED_FOR, $company?->id);
                if ($cart = $request->session()->get('cart')) {
                    $request->session()->put('cart', Bag::repriced($cart));
                }
            }

            return $next($request);
        } finally {
            CompanyPrices::use(null);
        }
    }
}
