<?php

namespace App\Services\Marketing;

use App\Mail\Marketing\CampaignEmail;
use App\Models\Automation;
use App\Models\Customer;
use App\Models\Order;
use App\Plugins\StoreEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Does what a store's automations say: at once when something happens, or on the day (RunAutomations). */
final class Automations
{
    /** The ones without waiting days. Called when the event is final (StoreEventObserver). */
    public function tellOf(StoreEvent $event): void
    {
        if (! $event->store->isOperational()) {
            return;
        }
        $before = app()->bound('tenant') ? app('tenant') : null;
        app()->instance('tenant', $event->store);
        try {
            // All are looked up before the first one runs: a tag that one gives is no reason for the next.
            Automation::whereNotNull('on_since')->where('days', 0)->whereIn('trigger', Automation::STARTED_BY[$event->name])->orderBy('id')->get()
                ->filter(fn (Automation $automation) => $automation->waiting()->whereKey($event->subject->id)->exists())
                ->each(fn (Automation $automation) => rescue(fn () => $this->run($automation, $event->subject->fresh())));
        } finally {
            $before ? app()->instance('tenant', $before) : app()->forgetInstance('tenant');
        }
    }

    /** Once for each order or customer, whoever asks. */
    public function run(Automation $automation, Order|Customer $record): void
    {
        // Together: neither an email that isn't written down nor one that was only written down.
        DB::transaction(function () use ($automation, $record) {
            if (! $automation->markSent($record)) {
                return;
            }
            $order = $record instanceof Order ? $record : null;
            $customer = $order ? $order->customer : $record;
            if ($automation->add_tag) {
                Customer::lockForUpdate()->find($customer->id)?->addTag($automation->add_tag);
            }
            if ($automation->sends_email && $customer->email && ! $customer->unsubscribed_at) {
                Mail::to($customer->email)->send(new CampaignEmail($automation, app('tenant'), $customer, $order));
            }
        });
    }
}
