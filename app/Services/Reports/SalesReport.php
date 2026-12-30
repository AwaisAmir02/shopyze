<?php

namespace App\Services\Reports;

use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Currency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The current store's sales over some whole days, next to the same number of
 * days before them. Money is that of paid orders, counted on the day the
 * order was placed, in the store's present currency: orders of a market count
 * at the rate they were made with, those from before the store changed its
 * currency don't. What a gift card paid is not money.
 */
class SalesReport
{
    public const RANGES = [7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days', 365 => 'Last 12 months'];
    public const DEFAULT_RANGE = 30;
    private const MAX_DAYS = 731;

    /** Longer periods are drawn per week. */
    private const MAX_DAILY = 92;

    /** What a line of an order cost, in the store's currency. */
    private const LINE_SQL = 'order_items.qty * order_items.price / COALESCE((SELECT exchange_rate FROM orders WHERE orders.id = order_items.order_id), 1)';

    public readonly int $days;
    private Collection $rows;

    public function __construct(public readonly Carbon $from, public readonly Carbon $to)
    {
        $this->days = (int) $from->diffInDays($to) + 1;
        $this->rows = Order::query()->where('created_at', '>=', $this->from->copy()->subDays($this->days))
            ->where('created_at', '<', $this->to->copy()->addDay())
            ->selectRaw('DATE(created_at) as day, COUNT(*) as orders')
            ->selectRaw("SUM(payment_status = 'paid' AND {$this->currencySql()}) as paid", [Currency::current()])
            ->selectRaw("SUM(CASE WHEN payment_status = 'paid' AND {$this->currencySql()} THEN {$this->moneySql()} ELSE 0 END) as revenue", [Currency::current()])
            ->groupBy('day')->toBase()->get()->keyBy('day');
    }

    /** From ?range=30 or ?from=2026-01-01&to=2026-01-31; anything else is the default range. */
    public static function fromInput(mixed $range, mixed $from, mixed $to): self
    {
        $day = fn ($text) => is_string($text) && Carbon::hasFormat($text, 'Y-m-d') ? Carbon::createFromFormat('!Y-m-d', $text) : null;

        if (($from = $day($from)) && ($to = $day($to)) && $from->lte($to)) {
            $earliest = $to->copy()->subDays(self::MAX_DAYS - 1);

            return new self($from->lt($earliest) ? $earliest : $from, $to);
        }
        $range = is_numeric($range) && isset(self::RANGES[(int) $range]) ? (int) $range : self::DEFAULT_RANGE;

        return new self(today()->subDays($range - 1), today());
    }

    /** The preset this period is, if any. */
    public function range(): ?int
    {
        return $this->to->isToday() && isset(self::RANGES[$this->days]) ? $this->days : null;
    }

    /** @return array{orders: int, paid: int, revenue: float, average: float} of the period, or of the one before it */
    public function totals(bool $before = false): array
    {
        $rows = $this->daysOf($before);
        $paid = (int) $rows->sum('paid');
        $revenue = (float) $rows->sum('revenue');

        return ['orders' => (int) $rows->sum('orders'), 'paid' => $paid, 'revenue' => $revenue, 'average' => $paid ? $revenue / $paid : 0.0];
    }

    /** How much a figure of totals() changed, in whole percent; null when there was nothing before. */
    public function change(string $figure): ?int
    {
        $before = $this->totals(true)[$figure];

        return $before > 0 ? (int) round(($this->totals()[$figure] - $before) / $before * 100) : null;
    }

    /**
     * What a line chart of $figure draws (resources/js/line-chart.js).
     *
     * @return list<array{label: string, value: float, before: float, before_label: string}>
     */
    public function series(string $figure): array
    {
        $step = $this->days > self::MAX_DAILY ? 7 : 1;
        // Whole weeks up to the last day: a short one at the end would look like a drop.
        $steps = fn (Collection $days) => $days->reverse()->chunk($step)->map->reverse()->reverse()->values();
        $now = $steps($this->daysOf(false));
        $before = $steps($this->daysOf(true));
        $label = fn (Collection $days) => $days->first()->date->format('M j') . ($days->count() > 1 ? ' – ' . $days->last()->date->format('M j') : '');

        return $now->map(fn ($days, $i) => [
            'label' => $label($days), 'value' => (float) $days->sum($figure),
            'before_label' => $label($before[$i]), 'before' => (float) $before[$i]->sum($figure),
        ])->all();
    }

    public function perWeek(): bool
    {
        return $this->days > self::MAX_DAILY;
    }

    /** What sold most in the period: [['product', 'qty', 'revenue'], ...]. Cancelled orders don't count. */
    public function topProducts(int $limit = 5): Collection
    {
        return OrderItem::whereHas('order', $this->sold(...))
            ->selectRaw('product_id, SUM(qty) as qty, SUM(' . self::LINE_SQL . ') as revenue')
            ->groupBy('product_id')->orderByDesc('qty')->orderByDesc('revenue')->limit($limit)
            ->with('product.images')->get();
    }

    /**
     * What sold most by category: [['name', 'qty', 'revenue'], ...]. A product
     * counts for the category it is in now.
     */
    public function topCategories(int $limit = 5): Collection
    {
        return OrderItem::whereHas('order', $this->sold(...))
            ->join('products', 'products.id', '=', 'order_items.product_id')->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->selectRaw('categories.id as category_id, categories.name as name, SUM(order_items.qty) as qty, SUM(' . self::LINE_SQL . ') as revenue')
            ->groupBy('categories.id', 'categories.name')->orderByDesc('revenue')->orderByDesc('qty')->limit($limit)->toBase()->get();
    }

    /**
     * Who ordered in the period: new customers, whose first order ever is in
     * it, and returning ones, who had ordered before it. Cancelled orders
     * don't count.
     *
     * @return array{new: array{customers: int, orders: int, revenue: float}, returning: array{customers: int, orders: int, revenue: float}}
     */
    public function customerSplit(): array
    {
        $before = Order::query()->from('orders as earlier')->withoutGlobalScopes()->selectRaw('1')
            ->whereColumn('earlier.customer_id', 'orders.customer_id')->whereColumn('earlier.tenant_id', 'orders.tenant_id')
            ->where('earlier.status', '!=', 'cancelled')->where('earlier.created_at', '<', $this->from);

        $rows = Order::query()->whereNotNull('customer_id')->where('status', '!=', 'cancelled')->tap($this->placed(...))
            ->selectRaw("EXISTS ({$before->toSql()}) as returning_customer", $before->getBindings())
            ->selectRaw('COUNT(DISTINCT customer_id) as customers, COUNT(*) as orders')
            ->selectRaw("SUM(CASE WHEN payment_status = 'paid' AND {$this->currencySql()} THEN {$this->moneySql()} ELSE 0 END) as revenue", [Currency::current()])
            ->groupBy('returning_customer')->toBase()->get()->keyBy('returning_customer');
        $side = fn (int $key) => ['customers' => (int) ($rows[$key]->customers ?? 0), 'orders' => (int) ($rows[$key]->orders ?? 0), 'revenue' => (float) ($rows[$key]->revenue ?? 0)];

        return ['new' => $side(0), 'returning' => $side(1)];
    }

    /** @return array<string, int> how many of the period's orders have each status now, every status, 0 for none */
    public function statuses(): array
    {
        $counts = Order::query()->tap($this->placed(...))->selectRaw('status, COUNT(*) as orders')->groupBy('status')->toBase()->pluck('orders', 'status');

        return array_map('intval', $counts->only(Order::STATUSES)->all()) + array_fill_keys(Order::STATUSES, 0);
    }

    private function placed(Builder $orders): void
    {
        $orders->where('orders.created_at', '>=', $this->from)->where('orders.created_at', '<', $this->to->copy()->addDay());
    }

    /** Orders of the period whose goods count as sold, in the store's currency. */
    private function sold(Builder $orders): void
    {
        $orders->where('status', '!=', 'cancelled')->whereRaw($this->currencySql(), [Currency::current()])->tap($this->placed(...));
    }

    /** One object per day, also for the days without orders. */
    private function daysOf(bool $before): Collection
    {
        $start = $before ? $this->from->copy()->subDays($this->days) : $this->from;

        return collect(range(0, $this->days - 1))->map(function ($i) use ($start) {
            $date = $start->copy()->addDays($i);
            $row = $this->rows->get($date->format('Y-m-d'));

            return (object) ['date' => $date, 'orders' => (int) ($row->orders ?? 0), 'paid' => (int) ($row->paid ?? 0), 'revenue' => (float) ($row->revenue ?? 0)];
        });
    }

    private function moneySql(): string
    {
        return Order::STORE_MONEY_SQL;
    }

    private function currencySql(): string
    {
        return Order::STORE_CURRENCY_SQL;
    }
}
