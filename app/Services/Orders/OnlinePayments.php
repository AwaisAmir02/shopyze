<?php

namespace App\Services\Orders;

use App\Exceptions\OrderStatusRefused;
use App\Exceptions\RefundRefused;
use App\Mail\Orders\NewOrder;
use App\Mail\Orders\OrderPlaced;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Tenant;
use App\Services\Payments\PaymentResult;
use App\Services\Payments\PaymentStatus;
use App\Services\Payments\SafepayGateway;
use App\Support\Currency;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

/**
 * Orders paid online, at the store's own Safepay account: the money never
 * passes through us. The order is written first and holds its goods; it is
 * paid only when Safepay itself says so, in a signed webhook or when asked.
 */
final class OnlinePayments
{
    /** An order that isn't paid by then is cancelled, and its goods can be sold again. */
    public const HOLD_HOURS = 2;

    public const KEYS = ['environment', 'api_key', 'secret_key', 'webhook_secret'];

    public function __construct(private Http $http)
    {
    }

    public static function isSetUp(Tenant $tenant): bool
    {
        return count(array_filter(array_intersect_key($tenant->payment_keys ?? [], array_flip(self::KEYS)))) === count(self::KEYS);
    }

    /** With sandbox keys anyone could "pay" with a test card, so then only the store's own team sees it. */
    public static function isOffered(Tenant $tenant): bool
    {
        return self::isSetUp($tenant) && ($tenant->payment_keys['environment'] === 'production' || auth('client')->check());
    }

    public function gateway(Tenant $tenant): SafepayGateway
    {
        return self::isSetUp($tenant) ? new SafepayGateway($this->http, $tenant->payment_keys) : throw new RuntimeException('This store has no Safepay keys.');
    }

    /** @return string the page where the shopper pays */
    public function start(Order $order, string $returnUrl): string
    {
        $amount = number_format($order->amountDue(), 2, '.', '');
        $currency = $order->currency_code ?: Currency::current();
        $checkout = $this->gateway($order->tenant)->checkout($amount, $currency, "Order {$order->order_number}", $returnUrl);
        $order->payments()->create(['reference' => $checkout->reference, 'amount' => $amount, 'currency' => $currency, 'status' => PaymentStatus::Pending]);

        return $checkout->url;
    }

    /** Asks Safepay about the tries that aren't paid yet, and brings $order up to date. */
    public function confirm(Order $order): void
    {
        foreach ($order->payments()->open()->latest('id')->take(5)->get() as $payment) {
            $this->settle($payment, $this->gateway($order->tenant)->status($payment->reference));
        }
        $order->refresh();
    }

    /** @return bool false when the result needs a person to look at it */
    public function settle(OrderPayment $payment, PaymentResult $result): bool
    {
        $isPaidNow = false;
        $applied = DB::transaction(function () use ($payment, $result, &$isPaidNow) {
            // Webhook, return page and scheduled check can arrive at once.
            $order = Order::lockForUpdate()->findOrFail($payment->order_id);
            $current = OrderPayment::lockForUpdate()->findOrFail($payment->id);

            if ($result->status === PaymentStatus::Refunded) {
                // In full, in the store's Safepay dashboard; our own refunds are written down already.
                if (($left = $current->left()) > 0) {
                    $order->update(['refunded_amount' => min($order->amountDue(), $order->refunded_amount + $left)]);
                    ActivityLog::log('order.refunded', "Order #{$order->order_number}: {$order->money($left)} was refunded at Safepay", $order, null, $order->tenant_id);
                }
                $current->update(['status' => PaymentStatus::Refunded, 'refunded_amount' => $current->amount, 'problem' => null]);

                return true;
            }
            if ($result->status === PaymentStatus::Paid && ! $result->isFor($current->amount, $current->currency)) {
                $paid = $result->amount === null ? 'an unknown amount' : Currency::format($result->amount, $result->currency);
                $current->update(['problem' => "Safepay says {$paid} was paid instead of {$order->money($current->amount)}. Look at it in your Safepay dashboard."]);

                return false;
            }
            if (! $current->isOpen() || $result->status === PaymentStatus::Pending) {
                return true;
            }
            $current->update(['status' => $result->status]);
            if ($result->status === PaymentStatus::Paid) {
                $current->update(['problem' => $order->payment_status === 'paid' ? 'The order was paid already, so this is a second payment. Give it back in your Safepay dashboard.' : null]);
                if ($order->payment_status !== 'paid') {
                    $order->update(['payment_status' => 'paid', 'payment_method' => Order::ONLINE]);
                    ActivityLog::log('order.payment_changed', "Order #{$order->order_number} paid online: {$order->money($current->amount)}", $order, null, $order->tenant_id);
                    $isPaidNow = true;
                }
            }

            return true;
        });
        $payment->refresh();

        if ($isPaidNow) {
            $this->paid($payment);
        }

        return $applied;
    }

    private function paid(OrderPayment $payment): void
    {
        $order = Order::findOrFail($payment->order_id);
        if ($order->status === 'cancelled') {
            try {
                OrderStatus::change($order, 'pending');
            } catch (OrderStatusRefused $e) {
                $payment->update(['problem' => 'This was paid after the order was cancelled. ' . $e->getMessage() . ' Give the money back.']);

                return;
            }
        }
        if ($order->customer?->email) {
            Mail::to($order->customer->email)->send(new OrderPlaced($order, app('tenant')));
        }
        NewOrder::tell($order, app('tenant'));
    }

    /** The payment that a refund of this order goes back on. */
    public static function refundable(Order $order): ?OrderPayment
    {
        return $order->payment_status === 'paid' ? $order->payments()->where('status', PaymentStatus::Paid)->orderBy('id')->get()->first(fn ($payment) => $payment->left() > 0) : null;
    }

    /**
     * Gives $amount back at Safepay, and writes it down on the payment. Call
     * it last in a transaction that holds the order.
     *
     * @param bool $byHand the store gave it back itself: only write it down
     * @throws RefundRefused
     */
    public function refund(Order $order, OrderPayment $payment, float $amount, bool $byHand = false): void
    {
        if ($amount > $payment->left()) {
            throw new RefundRefused("Only {$order->money($payment->left())} of the online payment is left to refund.");
        }
        if (! $byHand) {
            $gateway = $this->gateway($order->tenant);
            $value = number_format($amount, 2, '.', '');
            $amount === (float) $payment->amount
                ? $gateway->refund($payment->reference, $value, $payment->currency)
                : $gateway->refundPart($payment->reference, $value, $payment->currency);
        }
        $refunded = round($payment->refunded_amount + $amount, 2);
        $payment->update(['refunded_amount' => $refunded, 'status' => $refunded >= (float) $payment->amount ? PaymentStatus::Refunded : PaymentStatus::Paid, 'problem' => null]);
    }

    /** The whole online payment of a cancelled order. @throws RefundRefused */
    public function refundCancelled(Order $order, bool $byHand): void
    {
        DB::transaction(function () use ($order, $byHand) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $payment = self::refundable($order);
            $amount = $order->refundableCash();
            if ($order->status !== 'cancelled' || ! $payment || $amount <= 0) {
                throw new RefundRefused('There is nothing to refund.');
            }
            $order->update(['refunded_amount' => $order->refunded_amount + $amount]);
            ActivityLog::log('order.refunded', "Order #{$order->order_number}: {$order->money($amount)} given back" . ($byHand ? ' by hand' : ' at Safepay'), $order);
            $this->refund($order, $payment, $amount, $byHand);
        });
    }
}
