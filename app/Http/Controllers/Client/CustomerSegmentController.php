<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CustomerSegment;
use App\Services\Customers\CustomerFilters;
use App\Support\TenantRule;
use Illuminate\Http\Request;

/** Saved filters of the customers list. */
class CustomerSegmentController extends Controller
{
    public const MAX = 50;

    public function index()
    {
        return view('client.customers.segments', ['segments' => CustomerSegment::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $request->validate(['name' => ['required', 'string', 'max:100', TenantRule::unique('customer_segments', 'name')]] + CustomerFilters::RULES,
            ['name.unique' => 'You already have a segment with this name.']);
        $filters = CustomerFilters::from($request->all());
        if ($filters->isEmpty()) {
            return back()->withInput()->with('error', 'Choose at least one filter first; the search text is not part of a segment.');
        }
        if (CustomerSegment::count() >= self::MAX) {
            return back()->withInput()->with('error', 'You have ' . self::MAX . ' segments, which is the most a store can have. Delete one first.');
        }

        $segment = CustomerSegment::create(['name' => trim($request->input('name')), 'filters' => $filters->toArray()]);
        ActivityLog::log('segment.created', "Created customer segment \"{$segment->name}\"", $segment);

        return redirect()->route('client.customers.index', ['segment' => $segment->id])->with('success', 'Segment saved. It always shows who fits it at that moment.');
    }

    public function destroy(CustomerSegment $segment)
    {
        $segment->delete();
        ActivityLog::log('segment.deleted', "Deleted customer segment \"{$segment->name}\"");

        return redirect()->route('client.customers.segments.index')->with('success', 'Segment deleted. Its customers are still there.');
    }
}
