<?php

namespace App\Plugins;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Tells a store's plugins about its orders and customers, wherever in the app
 * they were written, once that is final. An order to be paid online counts as
 * placed when the money is in; before that the plugins hear nothing of it.
 */
class StoreEventObserver
{
    public function created(Order|Customer $record): void
    {
        if ($record instanceof Customer) {
            $this->tell(StoreEvent::CUSTOMER_CREATED, $record);
        } elseif (! $this->isUnpaidOnline($record->payment_method, $record->payment_status)) {
            $this->tell(StoreEvent::ORDER_PLACED, $record);
        }
    }

    public function updated(Order|Customer $record): void
    {
        if ($record instanceof Customer || $this->isUnpaidOnline($record->payment_method, $record->payment_status)) {
            return;
        }
        if ($this->isUnpaidOnline($record->getOriginal('payment_method'), $record->getOriginal('payment_status'))) {
            $this->tell(StoreEvent::ORDER_PLACED, $record);
        } elseif ($record->isDirty('status')) {
            $this->tell(StoreEvent::ORDER_STATUS_CHANGED, $record, $record->getOriginal('status'));
        }
    }

    private function isUnpaidOnline(?string $method, ?string $payment): bool
    {
        return $method === Order::ONLINE && $payment !== 'paid';
    }

    private function tell(string $name, Order|Customer $record, ?string $previousStatus = null): void
    {
        DB::afterCommit(fn () => rescue(function () use ($name, $record, $previousStatus) {
            if ($store = Tenant::find($record->tenant_id)) {
                app(StorePlugins::class)->tellOf(new StoreEvent($name, $store, $record, $previousStatus));
            }
        }));
    }
}
