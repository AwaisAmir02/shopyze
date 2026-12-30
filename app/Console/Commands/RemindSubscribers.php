<?php

namespace App\Console\Commands;

use App\Mail\Orders\ReorderReminder;
use App\Models\ProductSubscription;
use App\Models\Scopes\TenantScope;
use App\Support\StoreTime;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Emails the customers whose next order of a subscription product is due. Once a day (routes/console.php). */
class RemindSubscribers extends Command
{
    protected $signature = 'reorders:remind';

    protected $description = 'Remind customers whose next order of a subscription product is due';

    public function handle(): int
    {
        $failed = false;
        // The day is already over somewhere: each store looks at its own calendar below.
        $due = ProductSubscription::withoutGlobalScope(TenantScope::class)->whereNull('cancelled_at')->whereNull('paused_at')->where('next_on', '<=', today()->addDay());
        foreach ($due->lazyById(200) as $subscription) {
            if (! $subscription->tenant?->isOperational()) {
                continue;
            }
            app()->instance('tenant', $subscription->tenant);
            try {
                $this->remind($subscription);
            } catch (Throwable $e) {
                report($e);
                $this->error("Subscription {$subscription->id}: {$e->getMessage()}");
                $failed = true;
            } finally {
                app()->forgetInstance('tenant');
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function remind(ProductSubscription $subscription): void
    {
        $today = StoreTime::today();
        if ($subscription->next_on->gt($today) || ! $subscription->isActive()) {
            return;
        }
        if ($subscription->reminders >= ProductSubscription::MAX_REMINDERS) {
            $subscription->cancel();

            return;
        }
        // Not for sale at the moment: they hear of it once it is.
        if (! $subscription->bag()) {
            return;
        }
        for ($next = $subscription->next_on->copy(), $n = 1; $next->lte($today); $n++) {
            $next = $subscription->next_on->copy()->addMonthsNoOverflow($n * $subscription->repeat_months);
        }
        // Written down first, and only by one run: nobody gets the email twice.
        $isOurs = ProductSubscription::whereKey($subscription->id)->where('next_on', $subscription->next_on->toDateString())->whereNull('cancelled_at')->whereNull('paused_at')
            ->update(['next_on' => $next->toDateString(), 'reminded_on' => $today->toDateString(), 'reminders' => $subscription->reminders + 1]);
        if ($isOurs) {
            Mail::to($subscription->customer->email)->send(new ReorderReminder($subscription->tenant, $subscription));
            $this->line("Reminded of subscription {$subscription->id}");
        }
    }
}
