<?php

namespace App\Console\Commands;

use App\Models\AbandonedCheckout;
use App\Models\Customer;
use App\Models\Scopes\TenantScope;
use App\Services\Checkout\Bag;
use Illuminate\Console\Command;
use Throwable;

/**
 * Sends the first reminder of an abandoned checkout, in stores that turned
 * this on. Further ones are up to the store. Every ten minutes (routes/console.php).
 */
class RemindAbandonedCheckouts extends Command
{
    protected $signature = 'checkouts:remind';
    protected $description = 'Send the first reminder to shoppers who left at checkout, for stores that want that';

    /** Older ones are left alone: when a store turns this on, or after the server was down. */
    private const WITHIN_HOURS = 24;

    public function handle(): int
    {
        $failed = false;
        $rows = AbandonedCheckout::withoutGlobalScope(TenantScope::class)->with('tenant')
            ->whereRelation('tenant', 'auto_checkout_reminder', true)->whereNull('recovered_at')->where('reminders', 0)
            ->whereBetween('last_active_at', [now()->subHours(self::WITHIN_HOURS), now()->subMinutes(AbandonedCheckout::STALE_MINUTES)]);
        foreach ($rows->lazyById(200) as $row) {
            if (! $row->tenant?->isOperational()) {
                continue;
            }
            app()->instance('tenant', $row->tenant);
            try {
                if ($this->isWelcome($row) && $row->remind()) {
                    $this->line("Reminded of checkout {$row->id}");
                }
            } catch (Throwable $e) {
                report($e);
                $this->error("Checkout {$row->id}: {$e->getMessage()}");
                $failed = true;
            } finally {
                app()->forgetInstance('tenant');
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** Not to who wants no such emails, who had one for another bag today, or when nothing of the bag can be bought. */
    private function isWelcome(AbandonedCheckout $row): bool
    {
        return ! Customer::where('email', $row->email)->whereNotNull('unsubscribed_at')->exists()
            && ! AbandonedCheckout::where('email', $row->email)->where('reminded_at', '>', now()->subHours(AbandonedCheckout::HOURS_BETWEEN))->exists()
            && Bag::refreshed($row->cart) !== [];
    }
}
