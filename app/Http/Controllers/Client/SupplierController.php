<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Supplier;
use App\Support\TenantRule;
use Illuminate\Http\Request;

/** Whom the store buys from. */
class SupplierController extends Controller
{
    public function index()
    {
        return view('client.purchase-orders.suppliers', ['suppliers' => Supplier::withCount('purchaseOrders')->orderBy('name')->paginate(20)]);
    }

    public function store(Request $request)
    {
        $supplier = Supplier::create($this->fields($request));
        ActivityLog::log('supplier.created', "Added the supplier {$supplier->name}", $supplier);

        return back()->with('success', "{$supplier->name} added.");
    }

    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($this->fields($request, $supplier));

        return back()->with('success', "{$supplier->name} saved.");
    }

    /** Purchase orders keep the name. */
    public function destroy(Supplier $supplier)
    {
        $supplier->delete();
        ActivityLog::log('supplier.deleted', "Removed the supplier {$supplier->name}");

        return back()->with('success', "{$supplier->name} removed.");
    }

    private function fields(Request $request, ?Supplier $supplier = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', TenantRule::unique('suppliers', 'name')->ignore($supplier?->id)],
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:5000',
        ], ['name.unique' => 'You have a supplier with this name.']);
    }
}
