<?php

namespace App\Services\Companies;

use App\Models\Company;
use App\Models\CompanyPrice;
use App\Models\Product;

/**
 * The prices of the company that the signed-in shopper buys for. It is there
 * during a storefront request only (App\Http\Middleware\UseCompanyPrices), and
 * then Product::$price is the company's; the admin and everything that runs
 * in the background see the store's own prices.
 */
final class CompanyPrices
{
    /** @param array<int, array<int, string>> $prices product id => [from how many => price], the highest quantity first */
    private function __construct(public readonly Company $company, private readonly array $prices)
    {
    }

    public static function use(?Company $company): void
    {
        app()->forgetInstance(self::class);
        if ($company) {
            app()->instance(self::class, new self($company, CompanyPrice::where('company_id', $company->id)->orderByDesc('min_qty')->get()->groupBy('product_id')->map(fn ($rows) => $rows->pluck('price', 'min_qty')->all())->all()));
        }
    }

    public static function current(): ?self
    {
        return app()->bound(self::class) ? app(self::class) : null;
    }

    /** What one of so many costs; null when that is the store's own price. */
    public function of(?int $productId, int $qty = 1): ?string
    {
        foreach ($this->prices[$productId] ?? [] as $from => $price) {
            if ($qty >= $from) {
                return $price;
            }
        }

        return null;
    }

    /** The prices of larger quantities. @return array<int, string> from how many => price */
    public static function forMore(Product $product): array
    {
        $prices = array_filter(self::current()?->prices[$product->id] ?? [], fn ($from) => $from > 1, ARRAY_FILTER_USE_KEY);
        ksort($prices);

        return $prices;
    }

    /** The price in a query on products: [sql, bindings]. */
    public static function sql(): array
    {
        $company = self::current()?->company;

        return $company
            ? ['COALESCE((SELECT company_prices.price FROM company_prices WHERE company_prices.company_id = ? AND company_prices.product_id = products.id AND company_prices.min_qty = 1), products.price)', [$company->id]]
            : ['products.price', []];
    }
}
