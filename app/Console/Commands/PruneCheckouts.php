<?php

namespace App\Console\Commands;

use App\Models\AbandonedCheckout;
use Illuminate\Console\Command;

/** Forgets shoppers who left at checkout long ago: their email was given for an order, not to be kept. */
class PruneCheckouts extends Command
{
    protected $signature = 'checkouts:prune';

    protected $description = 'Delete abandoned checkouts older than ' . AbandonedCheckout::KEEP_DAYS . ' days';

    public function handle(): int
    {
        $deleted = AbandonedCheckout::withoutGlobalScopes()->where('last_active_at', '<', now()->subDays(AbandonedCheckout::KEEP_DAYS))->delete();
        $this->info("Deleted {$deleted} abandoned checkout(s).");

        return self::SUCCESS;
    }
}
