<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Client\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\Product;
use App\Models\StockTransfer;
use App\Services\Inventory\Stock;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Where the goods are: the locations, and how many of each product are at them. */
class LocationController extends Controller
{
    use ListsRecords;

    public function index(Request $request)
    {
        $search = $this->filterText($request, 'search');

        return view('client.locations.index', [
            'locations' => $this->all()->loadSum('stockLevels', 'qty'),
            'search' => $search,
            'products' => Product::where('product_type', Product::PHYSICAL)->when($search !== '', fn ($q) => $q->search($search))
                ->with('stockLevels', 'variants.stockLevels')->orderBy('name')->orderBy('id')->paginate(15)->withQueryString(),
            'transfers' => StockTransfer::latest()->latest('id')->limit(20)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $location = Location::create($this->fields($request));
        ActivityLog::log('location.created', "Added the location {$location->name}", $location);

        return back()->with('success', "{$location->name} added. It has no stock yet: transfer some to it, or type in what is there.");
    }

    public function update(Request $request, Location $location)
    {
        $location->update($this->fields($request, $location));

        return back()->with('success', "{$location->name} saved.");
    }

    /** From now on orders take their goods from here. */
    public function makeDefault(Location $location)
    {
        DB::transaction(function () use ($location) {
            Location::orderBy('id')->lockForUpdate()->get();
            Location::whereKeyNot($location->id)->update(['is_default' => false]);
            $location->update(['is_default' => true]);
        });
        ActivityLog::log('location.default', "Orders are now taken from {$location->name}", $location);

        return back()->with('success', "Your store now sells what is at {$location->name}.");
    }

    public function destroy(Location $location)
    {
        if ($location->is_default) {
            return back()->with('error', 'Orders are taken from this location. Make another one the default first.');
        }
        if ($location->stockLevels()->where('qty', '>', 0)->exists()) {
            return back()->with('error', "There is still stock at {$location->name}. Transfer it first, or set it to 0.");
        }
        $location->delete();
        ActivityLog::log('location.deleted', "Removed the location {$location->name}");

        return back()->with('success', "{$location->name} removed.");
    }

    /** One product at every location. */
    public function stock(Product $product)
    {
        abort_unless($product->isPhysical(), 404);

        return view('client.locations.stock', [
            'product' => $product,
            'locations' => $this->all(),
            'items' => $this->items($product),
            'transfers' => StockTransfer::where('product_id', $product->id)->latest()->latest('id')->limit(20)->get(),
        ]);
    }

    public function updateStock(Request $request, Product $product)
    {
        abort_unless($product->isPhysical(), 404);
        $data = $request->validate([
            'stock' => 'required|array', 'stock.*' => 'array', 'stock.*.*' => 'required|integer|min:0|max:2000000000',
            'was' => 'required|array', 'was.*' => 'array', 'was.*.*' => 'required|integer',
        ], [], ['stock.*.*' => 'stock']);
        $locations = $this->all()->keyBy('id');
        foreach ($this->items($product) as $key => $variant) {
            foreach ($data['stock'][$key] ?? [] as $id => $qty) {
                $by = (int) $qty - (int) ($data['was'][$key][$id] ?? $qty);
                if ($by !== 0 && $locations->has($id)) {
                    Stock::adjust($locations[$id], $product, $variant, $by);
                }
            }
        }

        return back()->with('success', 'Stock saved.');
    }

    public function transfer(Request $request, Product $product)
    {
        abort_unless($product->isPhysical(), 404);
        $data = $request->validate([
            'variant_id' => 'nullable|integer',
            'from' => ['required', TenantRule::exists('locations')],
            'to' => ['required', 'different:from', TenantRule::exists('locations')],
            'qty' => 'required|integer|min:1|max:2000000000',
            'note' => 'nullable|string|max:500',
        ], ['to.different' => 'Choose two different locations.']);
        $items = $this->items($product);
        $key = (int) ($data['variant_id'] ?? 0);
        abort_unless(array_key_exists($key, $items), 404);
        Stock::transfer($product, $items[$key], Location::findOrFail($data['from']), Location::findOrFail($data['to']),
            (int) $data['qty'], auth('client')->user()->name, $data['note'] ?? null);

        return back()->with('success', 'Stock transferred.');
    }

    /** What is counted of a product: its variants, or the product itself. @return array<int, \App\Models\ProductVariant|null> by variant id, 0 for the product */
    private function items(Product $product): array
    {
        $product->loadMissing('stockLevels', 'variants.stockLevels');

        return $product->variants->isEmpty() ? [0 => null] : $product->variants->keyBy('id')->all();
    }

    private function all()
    {
        Location::defaultOf(app('tenant')->id);

        return Location::orderByDesc('is_default')->orderBy('name')->get();
    }

    private function fields(Request $request, ?Location $location = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', TenantRule::unique('locations', 'name')->ignore($location?->id)],
            'address' => 'nullable|string|max:500',
        ], ['name.unique' => 'You already have a location with this name.']);
    }
}
