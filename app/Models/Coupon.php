<?php

namespace App\Models;

use App\Support\Currency;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use BelongsToTenant;

    public const TYPES = [
        'percentage' => 'Percentage off',
        'fixed' => 'Fixed amount off',
        'free_shipping' => 'Free shipping',
        'buy_x_get_y' => 'Buy X, get Y',
    ];

    protected $fillable = [
        'tenant_id',
        'code',
        'discount_type',
        'value',
        'min_purchase_amount',
        'buy_qty',
        'get_qty',
        'category_ids',
        'product_ids',
        'starts_at',
        'ends_at',
        'usage_limit',
        'used_count',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_purchase_amount' => 'decimal:2',
        'buy_qty' => 'integer',
        'get_qty' => 'integer',
        'category_ids' => 'array',
        'product_ids' => 'array',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'usage_limit' => 'integer',
        'used_count' => 'integer',
    ];

    /** The last day counts in full. */
    public function hasEnded(): bool
    {
        return $this->ends_at !== null && $this->ends_at->lt(today());
    }

    public function hasStarted(): bool
    {
        return $this->starts_at === null || $this->starts_at->lt(today()->addDay());
    }

    public function isUsedUp(): bool
    {
        return $this->usage_limit !== null && $this->used_count >= $this->usage_limit;
    }

    /** Why this bag can't have the coupon, in the shopper's words; null when it can. */
    public function problemWith(array $cart): ?string
    {
        if (! $this->hasStarted() || $this->hasEnded()) {
            return __('Invalid or expired coupon code.');
        }
        if ($this->isUsedUp()) {
            return __('This coupon has reached its usage limit.');
        }
        $subtotal = array_sum(array_map(fn ($item) => $item['price'] * $item['qty'], $cart));
        if ($this->min_purchase_amount > 0 && round($subtotal, 2) < (float) $this->min_purchase_amount) {
            return __('Coupon :code needs a bag of :amount or more.', ['code' => $this->code, 'amount' => Currency::format($this->min_purchase_amount)]);
        }
        $units = array_sum(array_column($this->eligible($cart), 'qty'));
        if ($units === 0) {
            return __('Coupon :code is not for the products in your bag.', ['code' => $this->code]);
        }
        if ($this->discount_type === 'buy_x_get_y' && $units < $this->buy_qty + $this->get_qty) {
            return __($this->isLimitedToProducts() ? 'Coupon :code needs :count of the products it is for in your bag; you have :mine.' : 'Coupon :code needs :count products in your bag; you have :mine.', ['code' => $this->code, 'count' => $this->buy_qty + $this->get_qty, 'mine' => $units]);
        }

        return null;
    }

    /**
     * What it takes off the goods; free delivery is not part of this.
     *
     * @param float $rate how many of the currency of $cart make one of the store's
     */
    public function discountOn(array $cart, float $rate = 1): float
    {
        $eligible = $this->eligible($cart);
        $goods = array_sum(array_map(fn ($item) => $item['price'] * $item['qty'], $eligible));

        return round(min($goods, match ($this->discount_type) {
            'percentage' => $goods * $this->value / 100,
            'buy_x_get_y' => $this->cheapestUnits($eligible) * $this->value / 100,
            'free_shipping' => 0,
            default => $this->value * $rate,
        }), 2);
    }

    public function givesFreeShipping(): bool
    {
        return $this->discount_type === 'free_shipping';
    }

    public function isLimitedToProducts(): bool
    {
        return $this->category_ids !== null || $this->product_ids !== null;
    }

    /** "10% off", "Buy 2, get 1 free" */
    public function summary(): string
    {
        $percent = rtrim(rtrim(number_format((float) $this->value, 2), '0'), '.');

        return match ($this->discount_type) {
            'percentage' => __(':percent% off', ['percent' => $percent]),
            'free_shipping' => __('Free shipping'),
            'buy_x_get_y' => __($this->value >= 100 ? 'Buy :buy, get :get free' : 'Buy :buy, get :get at :percent% off', ['buy' => $this->buy_qty, 'get' => $this->get_qty, 'percent' => $percent]),
            default => __(':amount off', ['amount' => Currency::format($this->value)]),
        };
    }

    /** The bag lines the coupon is for: a category includes the ones under it. */
    private function eligible(array $cart): array
    {
        if ($this->product_ids !== null) {
            return array_filter($cart, fn ($item) => in_array((int) $item['product_id'], array_map('intval', $this->product_ids), true));
        }
        if ($this->category_ids !== null) {
            $allowed = Category::withDescendants($this->category_ids);
            $categories = Product::whereIn('id', array_column($cart, 'product_id'))->pluck('category_id', 'id');

            return array_filter($cart, fn ($item) => in_array((int) $categories->get($item['product_id']), $allowed, true));
        }

        return $cart;
    }

    /** What the units given away cost: for every X + Y in the bag, the Y cheapest. */
    private function cheapestUnits(array $eligible): float
    {
        $units = array_sum(array_column($eligible, 'qty'));
        $left = intdiv($units, max(1, $this->buy_qty + $this->get_qty)) * $this->get_qty;
        usort($eligible, fn ($a, $b) => $a['price'] <=> $b['price']);

        $sum = 0;
        foreach ($eligible as $item) {
            $take = min($left, $item['qty']);
            $sum += $take * $item['price'];
            $left -= $take;
        }

        return $sum;
    }
}
