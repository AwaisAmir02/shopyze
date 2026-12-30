<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Client\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Services\Inventory\GoodsList;
use App\Services\Inventory\Stock;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Goods the store orders from its suppliers. */
class PurchaseOrderController extends Controller
{
    use ListsRecords;

    public function index(Request $request)
    {
        $status = $this->filterText($request, 'status');

        return view('client.purchase-orders.index', [
            'orders' => PurchaseOrder::with('items', 'location')->when(isset(PurchaseOrder::STATUSES[$status]), fn ($q) => $q->where('status', $status))
                ->orderByDesc('number')->paginate(20)->withQueryString(),
            'status' => $status,
        ]);
    }

    /** With ?goods=12_,15_31 (product_variant) it starts with these: the link of the low stock list. */
    public function create(Request $request)
    {
        $goods = collect(explode(',', $request->string('goods')))->filter()->take(20)->map(fn ($good) => explode('_', $good) + [1 => null]);

        return $this->form(new PurchaseOrder(['location_id' => Location::defaultOf(app('tenant')->id)->id]),
            GoodsList::typed($goods->map(fn ($good) => ['product_id' => $good[0], 'variant_id' => $good[1], 'qty' => 10])->all()));
    }

    public function store(Request $request)
    {
        $order = $this->save($request, new PurchaseOrder);
        ActivityLog::log('purchase_order.created', "Made {$order->name()} for {$order->supplier_name}", $order);

        return redirect()->route('client.purchase-orders.edit', $order)->with('success', "{$order->name()} saved. Mark it as ordered once the supplier has it.");
    }

    public function edit(PurchaseOrder $purchaseOrder)
    {
        return $this->form($purchaseOrder, $purchaseOrder->items->map(fn ($item) => $item->only('product_id', 'variant_id', 'qty', 'cost') + ['label' => $item->name])->all());
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder)
    {
        $this->save($request, $purchaseOrder);

        return back()->with('success', 'Saved.');
    }

    /** One step on, or an order back to a draft. */
    public function status(Request $request, PurchaseOrder $purchaseOrder)
    {
        $to = $request->validate(['status' => ['required', Rule::in(array_keys(PurchaseOrder::STATUSES))]])['status'];
        if ($to === PurchaseOrder::RECEIVED) {
            return $purchaseOrder->receive()
                ? back()->with('success', "Received. The goods are in the stock of {$purchaseOrder->location->name}.")
                : back()->with('error', $purchaseOrder->fresh()->isReceived() ? 'These goods were received already.' : 'Mark it as ordered first.');
        }
        // Not when it was received meanwhile: its goods are in stock.
        $from = $to === PurchaseOrder::ORDERED ? PurchaseOrder::DRAFT : PurchaseOrder::ORDERED;
        $done = PurchaseOrder::whereKey($purchaseOrder->id)->where('status', $from)->update(['status' => $to, 'ordered_at' => $to === PurchaseOrder::ORDERED ? now() : null]);
        if ($done) {
            ActivityLog::log('purchase_order.status', "{$purchaseOrder->name()} is now: " . strtolower(PurchaseOrder::STATUSES[$to]), $purchaseOrder);
        }

        return $done ? back()->with('success', $to === PurchaseOrder::ORDERED ? 'Marked as ordered. When the goods arrive, mark it as received.' : 'It is a draft again.') : back()->with('error', 'This purchase order has another status by now.');
    }

    public function destroy(PurchaseOrder $purchaseOrder)
    {
        if (! PurchaseOrder::whereKey($purchaseOrder->id)->where('status', '!=', PurchaseOrder::RECEIVED)->delete()) {
            return back()->with('error', 'Its goods are in stock, so it stays.');
        }
        ActivityLog::log('purchase_order.deleted', "Deleted {$purchaseOrder->name()} for {$purchaseOrder->supplier_name}");

        return redirect()->route('client.purchase-orders.index')->with('success', "{$purchaseOrder->name()} deleted.");
    }

    private function form(PurchaseOrder $order, array $lines)
    {
        $lines = old('_token') ? GoodsList::typed(old('items')) : $lines;
        $costs = self::lastCosts(array_column($lines, 'product_id'));

        return view('client.purchase-orders.form', [
            'order' => $order,
            'lines' => array_map(fn ($line) => $line + ['cost' => $costs[$line['product_id'] . '_' . $line['variant_id']] ?? ''], $lines),
            'suppliers' => Supplier::orderBy('name')->get(),
            'locations' => Location::orderByDesc('is_default')->orderBy('name')->get(),
        ]);
    }

    /** What each good cost the last time: "product_variant" => cost. */
    public static function lastCosts(array $productIds): array
    {
        return PurchaseOrderItem::whereIn('product_id', $productIds)->orderBy('id')->get()->mapWithKeys(fn ($item) => ["{$item->product_id}_{$item->variant_id}" => $item->cost])->all();
    }

    private function save(Request $request, PurchaseOrder $order): PurchaseOrder
    {
        $data = $request->validate(GoodsList::rules('items', 200) + [
            'items.*.cost' => 'required|numeric|min:0|max:9999999',
            'supplier_id' => ['required', $request->input('supplier_id') === 'new' ? 'string' : TenantRule::exists('suppliers')],
            'supplier_name' => 'exclude_unless:supplier_id,new|required|string|max:255',
            'location_id' => ['required', TenantRule::exists('locations')],
            'expected_on' => 'nullable|date|after:2000-01-01|before:2100-01-01',
            'note' => 'nullable|string|max:5000',
        ], ['items.required' => 'Add at least one product.', 'supplier_id.required' => 'Choose a supplier.'], ['location_id' => 'location', 'supplier_name' => 'name of the supplier', 'items.*.cost' => 'cost', 'items.*.qty' => 'quantity']);
        $goods = GoodsList::read($data['items'], 'items');

        return DB::transaction(function () use ($data, $goods, $order) {
            if ($order->exists) {
                $order = PurchaseOrder::lockForUpdate()->findOrFail($order->id);
                abort_if($order->isReceived(), 409, 'Its goods are in stock, so it can\'t be changed any more.');
            }
            $supplier = $data['supplier_id'] === 'new' ? Supplier::firstOrCreate(['name' => $data['supplier_name']]) : Supplier::findOrFail($data['supplier_id']);
            $order->fill(['supplier_id' => $supplier->id, 'supplier_name' => $supplier->name, 'location_id' => $data['location_id'], 'expected_on' => $data['expected_on'] ?? null, 'note' => $data['note'] ?? null])->save();
            $order->items()->delete();
            foreach ($goods as $good) {
                $order->items()->create(['product_id' => $good['product']->id, 'variant_id' => $good['variant']?->id, 'name' => Stock::label($good['product'], $good['variant']), 'qty' => $good['qty'], 'cost' => $good['line']['cost']]);
            }

            return $order;
        });
    }
}
