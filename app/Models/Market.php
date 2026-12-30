<?php

namespace App\Models;

use App\Support\Countries;
use App\Support\Currency;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Some countries that the store sells to in one currency and with their own
 * delivery options. The country an order goes to decides; one that is in no
 * market gets the store's own currency and delivery options.
 */
class Market extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'name', 'countries', 'currency_code', 'delivery'];

    protected $casts = ['countries' => 'array', 'delivery' => 'array'];

    protected static function booted(): void
    {
        $forget = fn () => app()->bound('tenant') ? app('tenant')->unsetRelation('markets') : null;
        static::saved($forget);
        static::deleted($forget);
    }

    /** @return Collection<int, self> the current store's markets that can take orders */
    public static function usable(): Collection
    {
        return app()->bound('tenant') ? app('tenant')->markets->filter->isUsable()->values() : collect();
    }

    public static function of(mixed $country): ?self
    {
        return is_string($country) ? self::usable()->first(fn (self $market) => in_array(strtoupper($country), $market->countries, true)) : null;
    }

    /** The country Cloudflare says the visitor is in, when it is in a market. */
    public static function visitorCountry(): ?string
    {
        $country = strtoupper((string) request()->headers->get('CF-IPCountry'));

        return self::of($country) ? $country : null;
    }

    /** Without a rate its prices can't be worked out: after the store changed its own currency. */
    public function isUsable(): bool
    {
        return ! $this->isForeign() || isset(Currency::extras()[$this->currency_code]);
    }

    /** Whether it sells in another currency than the store's own. */
    public function isForeign(): bool
    {
        return $this->currency_code !== Currency::current();
    }

    /** How many of its currency make one of the store's. */
    public function rate(): float
    {
        return $this->isForeign() ? (float) Currency::extras()[$this->currency_code]['rate'] : 1.0;
    }

    /** A bag with the prices of this market. */
    public function cart(array $cart): array
    {
        return array_map(fn ($line) => ['price' => (float) Currency::convertTo($line['price'], $this->currency_code)] + $line, $cart);
    }

    /**
     * Its delivery options as checkout sends them back. One that was changed
     * has another key, so nobody pays another price than they saw.
     *
     * @return Collection<string, ShippingMethod>
     */
    public function methods(): Collection
    {
        return collect($this->delivery)->mapWithKeys(fn ($row) => ["m{$this->id}-" . substr(md5("{$row['name']}|" . (float) $row['cost'] . "|{$row['estimated_days']}"), 0, 10) => new ShippingMethod($row)]);
    }

    /** "Kuwait, Oman, Qatar and 3 more" */
    public function countryNames(int $limit = 5): string
    {
        $names = array_map(Countries::name(...), $this->countries);

        return implode(', ', array_slice($names, 0, $limit)) . (count($names) > $limit ? ' and ' . (count($names) - $limit) . ' more' : '');
    }
}
