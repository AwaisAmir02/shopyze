<?php

namespace App\Services\Customers;

use App\Models\Customer;
use App\Models\Order;
use App\Support\Currency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Which customers: with a tag, with at least so many orders, who paid at
 * least so much. The days are those the orders were placed on, for both
 * numbers; days alone mean "ordered then". Cancelled orders don't count, and
 * money is that of paid orders in the store's present currency.
 */
final class CustomerFilters
{
    public const RULES = [
        'tag' => 'nullable|string|max:40',
        'min_orders' => 'nullable|integer|min:1|max:1000000',
        'min_spent' => 'nullable|numeric|min:0.01|max:99999999',
        'from' => 'nullable|date_format:Y-m-d',
        'to' => 'nullable|date_format:Y-m-d',
    ];

    /** @param array<string, string> $values only those that are set */
    private function __construct(private readonly array $values)
    {
    }

    /** Leaves out what is empty or makes no sense, so an address typed by hand can't fail. */
    public static function from(array $input): self
    {
        $values = [];
        foreach (array_keys(self::RULES) as $key) {
            $value = is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
            $fits = match ($key) {
                'tag' => mb_strlen($value) <= 40,
                'min_orders' => ctype_digit($value) && (int) $value > 0,
                'min_spent' => is_numeric($value) && $value > 0,
                default => Carbon::hasFormat($value, 'Y-m-d'),
            };
            if ($value !== '' && $fits) {
                $values[$key] = $value;
            }
        }

        return new self($values);
    }

    public function toArray(): array
    {
        return $this->values;
    }

    public function isEmpty(): bool
    {
        return $this->values === [];
    }

    public function apply(Builder $customers): Builder
    {
        ['tag' => $tag, 'min_orders' => $orders, 'min_spent' => $spent, 'from' => $from, 'to' => $to] = $this->values + array_fill_keys(array_keys(self::RULES), null);
        $placed = fn (Builder $q) => $q->where('status', '!=', 'cancelled')
            ->when($from, fn ($q) => $q->where('created_at', '>=', Carbon::createFromFormat('!Y-m-d', $from)))
            ->when($to, fn ($q) => $q->where('created_at', '<', Carbon::createFromFormat('!Y-m-d', $to)->addDay()));

        return $customers
            ->when($tag !== null, fn ($q) => $q->withTag($tag))
            ->when($orders || $from || $to, fn ($q) => $q->whereHas('orders', $placed, '>=', (int) ($orders ?: 1)))
            ->when($spent, fn ($q) => $q->whereIn('customers.id', $placed(Order::query())->select('customer_id')->whereNotNull('customer_id')
                ->where('payment_status', 'paid')->where(fn ($q) => $q->where('currency_code', Currency::current())->orWhereNull('currency_code'))
                ->groupBy('customer_id')->havingRaw('SUM(' . Order::MONEY_SQL . ') >= ?', [$spent])));
    }

    public function customers(): Builder
    {
        return $this->apply(Customer::query());
    }

    /** "Tagged VIP · 3 orders or more · Jan 1, 2026 – Jan 31, 2026" */
    public function describe(): string
    {
        $day = fn ($key) => isset($this->values[$key]) ? Carbon::createFromFormat('!Y-m-d', $this->values[$key])->format('M j, Y') : null;
        $dates = match (true) {
            $day('from') && $day('to') => "ordered {$day('from')} – {$day('to')}",
            (bool) $day('from') => "ordered since {$day('from')}",
            (bool) $day('to') => "ordered up to {$day('to')}",
            default => null,
        };

        return ucfirst(collect([
            isset($this->values['tag']) ? "tagged {$this->values['tag']}" : null,
            isset($this->values['min_orders']) ? $this->values['min_orders'] . ($this->values['min_orders'] == 1 ? ' order' : ' orders') . ' or more' : null,
            isset($this->values['min_spent']) ? 'paid ' . Currency::format($this->values['min_spent']) . ' or more' : null,
            $dates,
        ])->filter()->join(' · ')) ?: 'All customers';
    }
}
