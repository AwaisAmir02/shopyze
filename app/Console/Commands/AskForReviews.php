<?php

namespace App\Console\Commands;

use App\Mail\Orders\ReviewRequest;
use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Asks customers for reviews some days after their order was completed, in stores that want that. Once a day (routes/console.php). */
class AskForReviews extends Command
{
    protected $signature = 'reviews:ask';
    protected $description = 'Ask customers to review what they bought, for stores that have turned this on';

    /** Orders whose day was longer ago are left alone: when a store turns this on, or after the server was down. */
    private const CATCH_UP_DAYS = 7;

    public function handle(): int
    {
        $failed = false;
        foreach (Tenant::whereNotNull('review_request_days')->lazyById(100) as $store) {
            if (! $store->isOperational()) {
                continue;
            }
            app()->instance('tenant', $store);
            try {
                $this->askCustomersOf($store);
            } catch (Throwable $e) {
                report($e);
                $this->error("Store {$store->id}: {$e->getMessage()}");
                $failed = true;
            } finally {
                app()->forgetInstance('tenant');
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function askCustomersOf(Tenant $store): void
    {
        $days = $store->review_request_days;
        $orders = Order::with('customer')->where('status', 'completed')->whereNull('review_asked_at')
            ->whereBetween('status_since', [now()->subDays($days + self::CATCH_UP_DAYS), now()->subDays($days)])
            ->whereHas('customer', fn ($q) => $q->whereNull('unsubscribed_at'))
            // They have had enough trouble with it.
            ->whereDoesntHave('returns');
        foreach ($orders->lazyById(200) as $order) {
            // Written down first, and only by one run: nobody gets the email twice.
            $isOurs = Order::whereKey($order->id)->whereNull('review_asked_at')->toBase()->update(['review_asked_at' => now()]);
            if ($isOurs && $order->toReview()->isNotEmpty()) {
                Mail::to($order->customer->email)->send(new ReviewRequest($store, $order));
                $this->line("Asked about order {$order->order_number}");
            }
        }
    }
}
