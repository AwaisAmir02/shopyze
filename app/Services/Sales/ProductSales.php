<?php

namespace App\Services\Sales;

use App\Models\ProductListing;
use App\Models\Purchase;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Services\Payments\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Prices, owners and earnings of one ProductType. Its subclass adds the rules
 * of its own kind of product: what is free, and what being for sale means.
 */
abstract class ProductSales
{
    private const NOTHING_SOLD = ['sales' => 0, 'revenue' => [], 'refunded' => 0, 'free' => 0];

    /** @return array<string, string> every product of this type that can cost something: key => name, in the order they are shown */
    abstract protected function names(): array;

    /** Whether a store that owns nothing would have to buy this product. */
    abstract protected function costs(string $key): bool;

    /** Whether the store is using the product now. */
    abstract public function isInUse(Tenant $tenant, string $key): bool;

    /** @return class-string<ProductListing> the listings of this type */
    abstract protected function listingModel(): string;

    /** @return class-string<Purchase> the purchases of this type */
    abstract protected function purchaseModel(): string;

    public function exists(string $key): bool
    {
        return isset($this->names()[$key]);
    }

    /** The product's name; its key when it no longer exists. */
    public function name(string $key): string
    {
        return $this->names()[$key] ?? $key;
    }

    /** @return array<string, string> what can be given to a store: key => name */
    public function grantable(): array
    {
        return array_filter($this->names(), fn (string $key) => $this->costs($key), ARRAY_FILTER_USE_KEY);
    }

    /** Give a store a product for free. @return Purchase|null null when it can use it already */
    public function grant(Tenant $tenant, string $key): ?Purchase
    {
        return DB::transaction(function () use ($tenant, $key) {
            Tenant::lockForUpdate()->findOrFail($tenant->id); // two clicks, one grant

            return $this->costs($key) && ! in_array($key, $this->ownedBy($tenant), true)
                ? $this->give($tenant, $this->listings()[$key])
                : null;
        });
    }

    /** Every product's listing; one never listed gets an empty one that isn't for sale. @return array<string, ProductListing> key => listing */
    public function listings(): array
    {
        $model = $this->listingModel();
        $saved = $model::all()->keyBy('product_key');

        $listings = [];
        foreach (array_keys($this->names()) as $key) {
            $listings[$key] = $saved[$key] ?? new $model(['product_key' => $key]);
        }

        return $listings;
    }

    /** @return list<string> the keys of the products this store bought or was given */
    public function ownedBy(Tenant $tenant): array
    {
        return $this->paid()->where('tenant_id', $tenant->id)->pluck('product_key')->all();
    }

    /**
     * What every product sold. Refunded and free ones are counted apart.
     *
     * @return array<string, array{sales: int, revenue: array<string, float>, refunded: int, free: int}> by product key; revenue by currency
     */
    public function totals(): array
    {
        $totals = array_fill_keys(array_keys($this->names()), self::NOTHING_SOLD);
        $rows = $this->everyStores()->toBase()
            ->whereIn('status', [PaymentStatus::Paid->value, PaymentStatus::Refunded->value])
            ->groupBy('product_key', 'currency', 'status', 'gateway')
            ->selectRaw('product_key, currency, status, gateway, COUNT(*) as purchases, SUM(price_paid) as amount')->get();

        foreach ($rows as $row) {
            $total = &$totals[$row->product_key];
            $total ??= self::NOTHING_SOLD; // a product that no longer exists
            if ($row->gateway === Purchase::GATEWAY_EXISTING) {
                $total['free'] += $row->purchases;
            } elseif ($row->status === PaymentStatus::Refunded->value) {
                $total['refunded'] += $row->purchases;
            } else {
                $total['sales'] += $row->purchases;
                $total['revenue'][$row->currency] = ($total['revenue'][$row->currency] ?? 0) + (float) $row->amount;
            }
            unset($total);
        }

        return $totals;
    }

    /** What a store paid for more than once, e.g. in two tabs. @return list<array{int, string}> [tenant id, product key] */
    public function paidTwice(array $tenantIds): array
    {
        return $this->paid()->whereIn('tenant_id', $tenantIds)->where('gateway', '!=', Purchase::GATEWAY_EXISTING)
            ->groupBy('tenant_id', 'product_key')->havingRaw('COUNT(*) > 1')->toBase()->get(['tenant_id', 'product_key'])
            ->map(fn ($row) => [(int) $row->tenant_id, $row->product_key])->all();
    }

    /** Make a store the owner of a product without paying. */
    protected function give(Tenant $tenant, ProductListing $listing): Purchase
    {
        return $this->purchaseModel()::create([
            'tenant_id' => $tenant->id,
            'tenant_slug' => $tenant->slug,
            'product_key' => $listing->product_key,
            'price_paid' => 0,
            'currency' => $listing->currency,
            'status' => PaymentStatus::Paid,
            'gateway' => Purchase::GATEWAY_EXISTING,
        ]);
    }

    /** The purchases that make a store the owner, of every store. */
    protected function paid(): Builder
    {
        return $this->everyStores()->where('status', PaymentStatus::Paid);
    }

    private function everyStores(): Builder
    {
        return $this->purchaseModel()::withoutGlobalScope(TenantScope::class);
    }
}
