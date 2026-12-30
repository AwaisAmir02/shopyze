<?php

namespace App\Support;

use App\Models\Market;
use App\Models\Tenant;

/**
 * Store currencies: code -> symbol and display name, and the one place
 * amounts are formatted for display ("$1,500.00", "Rs 1,500.00").
 * To add a currency, add a line to CURRENCIES; nothing else changes.
 */
final class Currency
{
    /** Backfill/default for stores (existing prices were shown in "$"). */
    public const DEFAULT = 'USD';

    /** ISO 4217 code => [symbol, name, the country checkout starts with]. */
    public const CURRENCIES = [
        'USD' => ['symbol' => '$', 'name' => 'US Dollar', 'country' => 'US'],
        'PKR' => ['symbol' => 'Rs', 'name' => 'Pakistani Rupee', 'country' => 'PK'],
        'EUR' => ['symbol' => '€', 'name' => 'Euro', 'country' => 'DE'],
        'GBP' => ['symbol' => '£', 'name' => 'British Pound', 'country' => 'GB'],
        'AED' => ['symbol' => 'AED', 'name' => 'UAE Dirham', 'country' => 'AE'],
        'SAR' => ['symbol' => 'SAR', 'name' => 'Saudi Riyal', 'country' => 'SA'],
        'INR' => ['symbol' => '₹', 'name' => 'Indian Rupee', 'country' => 'IN'],
        'BDT' => ['symbol' => '৳', 'name' => 'Bangladeshi Taka', 'country' => 'BD'],
        'CAD' => ['symbol' => 'CA$', 'name' => 'Canadian Dollar', 'country' => 'CA'],
        'AUD' => ['symbol' => 'A$', 'name' => 'Australian Dollar', 'country' => 'AU'],
    ];

    private const EURO_COUNTRIES = ['AT', 'BE', 'BG', 'CY', 'DE', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PT', 'SI', 'SK'];

    /** Steps a converted price can be rounded to => name. */
    public const ROUNDING = ['0.01' => 'Exact', '1' => 'To 1', '5' => 'To 5', '10' => 'To 10', '50' => 'To 50', '100' => 'To 100'];

    /** Session key: the currency the shopper picked. */
    public const PICKED = 'shop_currency';

    public static function codes(): array
    {
        return array_keys(self::CURRENCIES);
    }

    /** The symbol for a code, or the code itself if it isn't mapped. */
    public static function symbol(?string $code): string
    {
        $code = strtoupper((string) $code) ?: self::DEFAULT;

        return self::CURRENCIES[$code]['symbol'] ?? $code;
    }

    /**
     * What goes before the number: "$" for symbols, "Rs " (with a space) for
     * symbols or codes that end in a letter, so "Rs 1,500.00" stays readable.
     */
    public static function prefix(?string $code = null): string
    {
        $symbol = self::symbol($code ?? self::current());

        return preg_match('/\p{L}$/u', $symbol) ? $symbol . ' ' : $symbol;
    }

    /** The current store's currency code (DEFAULT when no store is bound). */
    public static function current(?Tenant $tenant = null): string
    {
        $tenant ??= app()->bound('tenant') ? app('tenant') : null;

        return strtoupper((string) ($tenant?->currency_code ?: self::DEFAULT));
    }

    /**
     * The currencies a store shows besides its own. They only change what the
     * shopper reads: an order is in the store's own, or that of its Market.
     *
     * @return array<string, array{rate: float, round: float}>
     */
    public static function extras(): array
    {
        $extras = app()->bound('tenant') ? (app('tenant')->currencies ?? []) : [];

        // In the order of CURRENCIES; without what makes no sense.
        return array_filter(array_replace(array_intersect_key(self::CURRENCIES, $extras), array_intersect_key($extras, self::CURRENCIES)),
            fn ($extra, $code) => ($extra['rate'] ?? 0) > 0 && $code !== self::current(), ARRAY_FILTER_USE_BOTH);
    }

    /** @return list<string> what the shopper can choose from; empty when there is nothing to choose */
    public static function choices(): array
    {
        return ($extras = array_keys(self::extras())) ? [self::current(), ...$extras] : [];
    }

    /**
     * The currency this shopper sees: the one they picked, else that of the
     * country Cloudflare says they are in, else the store's own. The language
     * of the browser says too little: "en-US" is common everywhere.
     */
    public static function shown(): string
    {
        if (! $choices = self::choices()) {
            return self::current();
        }
        $picked = request()->hasSession() ? request()->session()->get(self::PICKED) : null;
        if (in_array($picked, $choices, true)) {
            return $picked;
        }
        $country = strtoupper((string) request()->headers->get('CF-IPCountry'));
        if ($market = Market::of($country)) {
            return $market->currency_code;
        }
        foreach ($choices as $code) {
            if (self::CURRENCIES[$code]['country'] === $country || ($code === 'EUR' && in_array($country, self::EURO_COUNTRIES, true))) {
                return $code;
            }
        }

        return self::current();
    }

    /** Whether the shopper sees another currency than they pay in. */
    public static function isConverted(): bool
    {
        return self::shown() !== self::current();
    }

    /** An amount of the store in the shopper's currency; exactly $amount when that is the store's own. */
    public static function convert(float|int|string|null $amount): float|int|string|null
    {
        return self::convertTo($amount, self::shown());
    }

    /** An amount of the store in one of its currencies, at the store's rate and rounding. */
    public static function convertTo(float|int|string|null $amount, string $code): float|int|string|null
    {
        $extra = self::extras()[$code] ?? null;
        if (! $extra) {
            return $amount;
        }
        $converted = (float) $amount * $extra['rate'];
        $step = (float) ($extra['round'] ?? 0.01);
        $rounded = round(round($converted / $step) * $step, 2);

        // Rounding must not make something free.
        return $rounded == 0 && $converted > 0 ? max(0.01, round($converted, 2)) : $rounded;
    }

    /** What a shopper reads: "Rs 2,785.00" for $10 when they chose rupees. */
    public static function price(float|int|string|null $amount): string
    {
        return self::format(self::convert($amount), self::shown());
    }

    /** What a bag costs in the shopper's currency: its lines as they are shown, added up. */
    public static function bagPrice(array $cart): float
    {
        return round(array_sum(array_map(fn ($line) => self::convert($line['price']) * $line['qty'], $cart)), 2);
    }

    /** The two-letter country most shoppers of the current store are in, going by its currency. */
    public static function country(): string
    {
        return self::CURRENCIES[self::current()]['country'] ?? 'US';
    }

    /** "$1,500.00" / "Rs 1,500.00" / "-Rs 50.00", in $code or the current store's currency. */
    public static function format(float|int|string|null $amount, ?string $code = null): string
    {
        $amount = (float) $amount;

        return ($amount < 0 ? '-' : '') . self::prefix($code ?? self::current()) . number_format(abs($amount), 2);
    }
}
