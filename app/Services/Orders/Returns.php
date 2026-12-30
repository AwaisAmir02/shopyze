<?php

namespace App\Services\Orders;

use App\Exceptions\RefundRefused;
use App\Mail\Orders\ReturnUpdated;
use App\Models\ActivityLog;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\OrderReturn;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Returns of an order: requested, then approved or rejected by the store, and
 * after approval refunded. A refund is taken off the order's money, so that
 * every report knows of it; what had been paid with a gift card goes back on
 * the card once the cash part is used up.
 */
final class Returns
{
    public function __construct(private OnlinePayments $payments)
    {
    }

    /**
     * @param array<int|string, mixed> $wanted order item id => how many go back
     * @throws ValidationException
     */
    public function open(Order $order, array $wanted, string $reason, string $by): OrderReturn
    {
        return DB::transaction(function () use ($order, $wanted, $reason, $by) {
            // Held, so that the same goods can't be sent back twice.
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($order->status === 'cancelled') {
                throw ValidationException::withMessages(['items' => 'This order was cancelled.']);
            }
            $left = $order->returnable();
            $items = [];
            foreach ($order->items as $item) {
                $qty = (int) ($wanted[$item->id] ?? 0);
                if ($qty > $left[$item->id]) {
                    throw ValidationException::withMessages(['items' => "Only {$left[$item->id]} of {$item->label()} can still be returned."]);
                }
                if ($qty > 0) {
                    $items[] = ['order_item_id' => $item->id, 'qty' => $qty];
                }
            }
            if (! $items) {
                throw ValidationException::withMessages(['items' => 'Choose at least one item to return.']);
            }

            $return = $order->returns()->create(['requested_by' => $by, 'items' => $items, 'reason' => $reason, 'status' => OrderReturn::REQUESTED]);
            ActivityLog::log('order.return_requested', "Order #{$order->order_number} return requested: {$reason}", $order);

            return $return;
        });
    }

    /** Approves or rejects a request. */
    public function answer(OrderReturn $return, bool $approve, ?string $note): bool
    {
        return $this->move($return, OrderReturn::REQUESTED, function (OrderReturn $return) use ($approve, $note) {
            $return->update(['status' => $approve ? OrderReturn::APPROVED : OrderReturn::REJECTED, 'note' => $note]);
        });
    }

    /**
     * Ends an approved return. $amount 0 is fine: nothing was paid, or the
     * goods were exchanged. What was paid online goes back through Safepay,
     * unless the store gave it back itself ($byHand).
     *
     * @throws ValidationException
     */
    public function refund(OrderReturn $return, float $amount, bool $restock, bool $byHand = false): bool
    {
        return $this->move($return, OrderReturn::APPROVED, function (OrderReturn $return, Order $order) use ($amount, $restock, $byHand) {
            if ($order->status === 'cancelled' && $amount > 0) {
                throw ValidationException::withMessages(['refund_amount' => 'This order was cancelled, so it has nothing to refund.']);
            }
            if ($amount > $order->refundable()) {
                throw ValidationException::withMessages(['refund_amount' => 'At most ' . $order->money($order->refundable()) . ' can be refunded.']);
            }

            $cash = min($amount, $order->refundableCash());
            $credit = round($amount - $cash, 2);
            if ($credit > 0) {
                GiftCard::lockForUpdate()->findOrFail($order->gift_card_id)->increment('remaining_balance', $credit);
            }
            // Cancelling the order has put them back already.
            $restock = $restock && ! $order->stock_returned_at;
            $order->update(['refunded_amount' => $order->refunded_amount + $cash, 'gift_card_refunded' => $order->gift_card_refunded + $credit]);

            if ($restock) {
                foreach (OrderWriter::inOrder(array_map(fn ($line) => $line['item']->only('product_id', 'variant_id') + ['qty' => $line['qty']], $return->lines())) as $line) {
                    OrderWriter::moveStock($line, $line['qty'], $order->location_id);
                }
            }
            $return->update(['status' => OrderReturn::REFUNDED, 'refund_amount' => $amount, 'restocked' => $restock]);

            // Last: nothing after it may fail once the money is on its way.
            if ($cash > 0 && $payment = OnlinePayments::refundable($order)) {
                try {
                    $this->payments->refund($order, $payment, $cash, $byHand);
                } catch (RefundRefused $e) {
                    throw ValidationException::withMessages(['refund_amount' => $e->getMessage() . ' Nothing was changed here. If you gave the money back another way, tick that box.']);
                }
            }
        });
    }

    /** What the goods of a return cost the customer: their share of the order after its discount, with tax, without delivery. */
    public static function worth(OrderReturn $return): float
    {
        $order = $return->order;
        $goods = array_sum(array_map(fn ($line) => $line['item']->price * $line['qty'], $return->lines()));
        $worth = $order->subtotal > 0 ? $goods / $order->subtotal * ($order->subtotal - $order->coupon_discount + $order->tax_cost) : 0;

        return round(min($worth, $order->refundable()), 2);
    }

    /** One step, from $from only: a second click changes nothing. */
    private function move(OrderReturn $return, string $from, \Closure $step): bool
    {
        $done = DB::transaction(function () use ($return, $from, $step) {
            $order = Order::lockForUpdate()->findOrFail($return->order_id);
            $return = OrderReturn::lockForUpdate()->findOrFail($return->id);
            if ($return->status !== $from) {
                return null;
            }
            $return->setRelation('order', $order);
            $step($return, $order);
            ActivityLog::log('order.return_' . $return->status, "Order #{$order->order_number} return {$return->status}"
                . ($return->status === OrderReturn::REFUNDED ? ': ' . $order->money($return->refund_amount) . ($return->restocked ? ', items back in stock' : '') : ''), $order);

            return $return;
        });
        if ($done && $email = $done->order->customer?->email) {
            Mail::to($email)->send(new ReturnUpdated($done, app('tenant')));
        }

        return $done !== null;
    }
}
