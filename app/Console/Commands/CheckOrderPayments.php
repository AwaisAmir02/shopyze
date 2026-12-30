<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Scopes\TenantScope;
use App\Services\Orders\OnlinePayments;
use App\Services\Orders\OrderStatus;
use Illuminate\Console\Command;
use Throwable;

/**
 * Asks Safepay about shoppers' payments whose webhook didn't arrive, and
 * cancels orders that were not paid in time. Every ten minutes (routes/console.php).
 */
class CheckOrderPayments extends Command
{
    protected $signature = 'orders:check-payments';

    protected $description = 'Ask Safepay about unpaid online orders, and cancel those not paid in time';

    /** When Safepay can't be asked, an order is kept this long at most. */
    private const GIVE_UP_HOURS = 24;

    public function handle(OnlinePayments $payments): int
    {
        $failed = false;
        $ids = OrderPayment::withoutGlobalScope(TenantScope::class)->open()->where('created_at', '>', now()->subHours(self::GIVE_UP_HOURS))->pluck('order_id')
            ->merge(Order::withoutGlobalScope(TenantScope::class)->where('payment_method', Order::ONLINE)->where('payment_status', '!=', 'paid')->where('status', 'pending')->pluck('id'))
            ->unique();
        foreach ($ids as $id) {
            $order = Order::withoutGlobalScope(TenantScope::class)->with('tenant')->find($id);
            if (! $order?->tenant) {
                continue;
            }
            app()->instance('tenant', $order->tenant);
            try {
                $this->check($order, $payments);
            } catch (Throwable $e) {
                report($e);
                $this->error("{$order->order_number}: {$e->getMessage()}");
                $failed = true;
            } finally {
                app()->forgetInstance('tenant');
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function check(Order $order, OnlinePayments $payments): void
    {
        $lastTry = $order->payments()->max('created_at') ?? $order->created_at;
        $isOlder = fn (int $hours) => now()->subHours($hours)->gte($lastTry);
        try {
            $payments->confirm($order);
        } catch (Throwable $e) {
            if (! $isOlder(self::GIVE_UP_HOURS)) {
                throw $e;
            }
        }
        if ($order->awaitsOnlinePayment() && $order->status === 'pending' && $isOlder(OnlinePayments::HOLD_HOURS)) {
            OrderStatus::change($order, 'cancelled');
            $this->line("{$order->order_number}: not paid, cancelled");
        }
    }
}
