<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\Reports\SalesReport;
use Illuminate\Http\Request;

/** What was sold in the chosen days, to whom, and what became of the orders. */
class AnalyticsController extends Controller
{
    public function __invoke(Request $request)
    {
        return view('client.analytics', [
            'report' => SalesReport::fromInput($request->query('range'), $request->query('from'), $request->query('to')),
        ]);
    }
}
