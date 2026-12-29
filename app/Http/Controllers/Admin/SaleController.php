<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\RefundRefused;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Purchase;
use App\Models\Tenant;
use App\Services\Sales\ProductType;
use App\Services\Theme\ThemeRegistry;
use Illuminate\Http\Request;
use Throwable;

/** What themes and plugins earned, refunds, and giving a store one of them for free or taking that back. */
class SaleController extends Controller
{
    public function index(Request $request)
    {
        $type = ProductType::tryFrom($request->string('type')->value());
        $types = $type ? [$type] : ProductType::cases();
        $purchases = Purchase::with('tenant')->when($type, fn ($query) => $query->where('product_type', $type))
            ->latest('id')->paginate(20)->withQueryString();
        $tenantIds = $purchases->pluck('tenant_id')->filter()->all();

        return view('admin.sales.index', [
            'type' => $type,
            'types' => $types,
            'sales' => $this->byType(fn (ProductType $type) => $type->sales()),
            'paidTwice' => $this->byType(fn (ProductType $type) => $type->sales()->paidTwice($tenantIds)),
            'grantable' => array_filter(array_combine(array_column($types, 'value'), array_map(fn (ProductType $type) => $type->sales()->grantable(), $types))),
            'purchases' => $purchases,
            'problems' => Purchase::with('tenant')->open()->whereNotNull('problem')->latest('id')->get(),
            'stores' => Tenant::orderBy('name')->get(['name', 'slug']),
        ]);
    }

    public function refund(Purchase $purchase)
    {
        $sales = $purchase->product_type->sales();
        $wasInUse = $purchase->tenant && $sales->isInUse($purchase->tenant, $purchase->product_key);

        try {
            $purchase->product_type->checkout()->refund($purchase);
        } catch (RefundRefused $e) {
            return $this->back('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return $this->back('error', 'The refund could not be completed. Please try again: the payment is checked first, so it is never refunded twice.');
        }

        return $this->back('success', "Refunded {$purchase->formattedPrice()} for {$sales->name($purchase->product_key)} to {$purchase->tenant_slug}." . $this->whatChanged($purchase, $wasInUse));
    }

    /** Take back something given for free. */
    public function revoke(Purchase $purchase)
    {
        $sales = $purchase->product_type->sales();
        $wasInUse = $purchase->tenant && $sales->isInUse($purchase->tenant, $purchase->product_key);

        if (! $purchase->product_type->checkout()->revoke($purchase)) {
            return $this->back('error', 'Only something given for free can be taken back. Refund what was paid for.');
        }

        return $this->back('success', "Took {$sales->name($purchase->product_key)} back from {$purchase->tenant_slug}." . $this->whatChanged($purchase, $wasInUse));
    }

    /** What losing the product did to the store, to end the message with. */
    private function whatChanged(Purchase $purchase, bool $wasInUse): string
    {
        if (! $wasInUse || $purchase->product_type->sales()->isInUse($purchase->tenant->refresh(), $purchase->product_key)) {
            return '';
        }

        return match ($purchase->product_type) {
            ProductType::Theme => ' The store is back on the ' . app(ThemeRegistry::class)->default()->name . ' theme.',
            ProductType::Plugin => ' The plugin is off now.',
        };
    }

    public function grant(Request $request)
    {
        $data = $request->validate([
            'store' => 'required|string|exists:tenants,slug',
            'product' => 'required|string', // "<type>:<key>"
        ], ['store.exists' => 'There is no store with this address.']);
        [$type, $key] = explode(':', $data['product'], 2) + [1 => ''];
        $type = ProductType::tryFrom($type) ?? abort(404);
        $sales = $type->sales();
        abort_unless($sales->exists($key), 404);
        $product = "the {$sales->name($key)} {$type->value}";
        $store = Tenant::where('slug', $data['store'])->firstOrFail();

        $purchase = $sales->grant($store, $key);
        if (! $purchase) {
            return $this->back('error', "{$store->name} can already use {$product}.");
        }
        ActivityLog::log("{$type->value}.granted", "Gave {$product} to \"{$store->name}\" for free", $purchase, null, $store->id);

        return $this->back('success', "{$store->name} can now use {$product} for free.");
    }

    /** @return array<string, mixed> product type => what $value gives for it */
    private function byType(callable $value): array
    {
        $values = [];
        foreach (ProductType::cases() as $type) {
            $values[$type->value] = $value($type);
        }

        return $values;
    }

    private function back(string $level, string $message)
    {
        return redirect()->route('admin.sales.index')->with($level, $message);
    }
}
