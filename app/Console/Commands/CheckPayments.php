<?php

namespace App\Console\Commands;

use App\Models\Purchase;
use App\Models\Scopes\TenantScope;
use App\Services\Payments\PaymentStatus;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Asks the gateway about purchases of themes and plugins that aren't paid yet, for when its
 * webhook never arrived and the owner didn't come back to the store. Recently
 * failed ones are asked about too: the owner may have tried again and paid.
 *
 * With --paid it asks about the paid ones instead, for refunds made in the
 * gateway's own dashboard whose webhook never arrived.
 *
 * Scheduled in routes/console.php: every ten minutes, and once a day with --paid.
 */
class CheckPayments extends Command
{
    /** After this long an unpaid purchase counts as failed and is no longer checked. */
    private const ABANDONED_AFTER_DAYS = 3;

    /** Cards can be refunded for 90 days after the payment, which can come a few days after the purchase. */
    private const REFUNDABLE_FOR_DAYS = 100;

    protected $signature = 'payments:check
        {--paid : Look for refunds of paid purchases instead of payments of unpaid ones}
        {--dry-run : List the purchases without checking them}';

    protected $description = 'Ask the payment gateway about purchases of themes and plugins';

    public function handle(): int
    {
        $kind = $this->option('paid') ? 'paid' : 'unpaid';
        $purchases = $this->option('paid') ? $this->paid() : $this->unpaid();

        if ($purchases->isEmpty()) {
            $this->info($this->option('paid') ? 'No paid purchases to check.' : 'No unpaid purchases.');
            return self::SUCCESS;
        }

        $failed = false;
        foreach ($purchases as $purchase) {
            $label = "#{$purchase->id} {$purchase->product_type->value} {$purchase->product_key} for {$purchase->tenant_slug}";

            if ($this->option('dry-run')) {
                $this->line(ucfirst($kind) . ": {$label}, since {$purchase->created_at}");
                continue;
            }

            // One purchase the gateway can't answer for must not hold up the others.
            try {
                $status = $this->option('paid') ? $purchase->product_type->checkout()->confirmPaid($purchase) : $this->checkUnpaid($purchase);
                $this->line("{$label}: {$status->value}");
            } catch (Throwable $e) {
                report($e);
                $this->error("{$label}: {$e->getMessage()}");
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function unpaid(): Collection
    {
        return Purchase::withoutGlobalScope(TenantScope::class)->open()
            ->where(fn ($query) => $query->where('status', PaymentStatus::Pending)
                ->orWhere(fn ($failed) => $failed->whereNotNull('gateway_reference')->where('created_at', '>=', $this->abandonedBefore()))
                // Money came in, but the wrong amount: it may be given back or completed.
                ->orWhere(fn ($wrong) => $wrong->whereNotNull('problem')->where('created_at', '>=', now()->subDays(self::REFUNDABLE_FOR_DAYS))))
            ->orderBy('id')->get();
    }

    /** Those whose money can still go back. */
    private function paid(): Collection
    {
        return Purchase::withoutGlobalScope(TenantScope::class)->sold()->whereNotNull('gateway_reference')
            ->where('created_at', '>=', now()->subDays(self::REFUNDABLE_FOR_DAYS))
            ->orderBy('id')->get();
    }

    private function checkUnpaid(Purchase $purchase): PaymentStatus
    {
        $checkout = $purchase->product_type->checkout();
        if ($checkout->confirm($purchase) === PaymentStatus::Pending && $purchase->created_at->lt($this->abandonedBefore())) {
            $checkout->abandon($purchase);
        }

        return $purchase->status;
    }

    private function abandonedBefore(): Carbon
    {
        return now()->subDays(self::ABANDONED_AFTER_DAYS);
    }
}
