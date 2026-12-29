<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Support\Currency;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The shopper picks the currency they want to read prices in. */
class CurrencyController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate(['currency' => ['required', Rule::in(Currency::choices())]]);
        $request->session()->put(Currency::PICKED, $data['currency']);

        return back();
    }
}
