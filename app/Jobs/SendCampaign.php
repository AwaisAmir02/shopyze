<?php

namespace App\Jobs;

use App\Mail\Marketing\CampaignEmail;
use App\Models\MarketingCampaign;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Puts the emails of a campaign in the queue, one part of the customers at a
 * time, and then itself again for the next part. The place it got to is saved
 * together with the emails, so a job that is tried again goes on from there.
 */
class SendCampaign implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    private const PART = 100;

    public int $tries = 3;

    public function __construct(public int $campaignId, public int $tenantId)
    {
    }

    public function handle(): void
    {
        // The filters of a segment look at the store of the request; here there is none.
        $before = app()->bound('tenant') ? app('tenant') : null;
        $tenant = Tenant::find($this->tenantId);
        if (! $tenant?->isOperational()) {
            return;
        }
        app()->instance('tenant', $tenant);
        try {
            $more = DB::transaction(fn () => $this->part($tenant));
        } finally {
            $before ? app()->instance('tenant', $before) : app()->forgetInstance('tenant');
        }
        if ($more) {
            self::dispatch($this->campaignId, $this->tenantId);
        }
    }

    /** @return bool whether there are more */
    private function part(Tenant $tenant): bool
    {
        $campaign = MarketingCampaign::lockForUpdate()->find($this->campaignId);
        if (! $campaign?->isSent() || $campaign->finished_at) {
            return false;
        }

        $customers = $campaign->recipients()->where('customers.id', '>', $campaign->last_customer_id)->orderBy('customers.id')->limit(self::PART)->get();
        foreach ($customers as $customer) {
            Mail::to($customer->email)->send(new CampaignEmail($campaign, $tenant, $customer));
        }
        $more = $customers->count() === self::PART;
        $campaign->update([
            'last_customer_id' => $customers->last()?->id ?? $campaign->last_customer_id,
            'sent_count' => $campaign->sent_count + $customers->count(),
            'finished_at' => $more ? null : now(),
        ]);

        return $more;
    }
}
