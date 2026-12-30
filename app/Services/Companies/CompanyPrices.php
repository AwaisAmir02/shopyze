<?php

namespace App\Services\Companies;

use App\Models\Company;
use App\Models\CompanyPrice;

/**
 * The prices of the company that the signed-in shopper buys for. It is there
 * during a storefront request only (App\Http\Middleware\UseCompanyPrices), and
 * then Product::$price is the company's; the admin and everything that runs
 * in the background see the store's own prices.
 */
final class CompanyPrices
{
    /** @param array<int, string> $prices product id => price */
    private function __construct(public readonly Company $company, private readonly array $prices)
    {
    }

    public static function use(?Company $company): void
    {
        app()->forgetInstance(self::class);
        if ($company) {
            app()->instance(self::class, new self($company, CompanyPrice::where('company_id', $company->id)->pluck('price', 'product_id')->all()));
        }
    }

    public static function current(): ?self
    {
        return app()->bound(self::class) ? app(self::class) : null;
    }

    public function of(?int $productId): ?string
    {
        return $this->prices[$productId] ?? null;
    }

    /** The price in a query on products: [sql, bindings]. */
    public static function sql(): array
    {
        $company = self::current()?->company;

        return $company
            ? ['COALESCE((SELECT company_prices.price FROM company_prices WHERE company_prices.company_id = ? AND company_prices.product_id = products.id), products.price)', [$company->id]]
            : ['products.price', []];
    }
}
