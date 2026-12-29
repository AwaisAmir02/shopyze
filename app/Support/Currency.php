<?php

namespace App\Support;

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
    ];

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
