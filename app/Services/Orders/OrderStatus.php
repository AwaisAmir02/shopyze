<?php

namespace App\Services\Orders;

use App\Exceptions\OrderStatusRefused;
use App\Mail\Orders\OrderStatusChanged;
use App\Models\ActivityLog;
use App\Models\ClientUser;
use App\Models\Order;
use App\Models\ProductSubscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** The one way to give an order another status, with all that hangs on it. */
final class OrderStatus
{
    /**
     * Sets the status, settles stock, coupon, gift card and subscriptions, writes it down and tells
     * the customer. False if the order already had it.
     *
     * @throws OrderStatusRefused when a cancelled order can't be taken up again; nothing is changed then
     */
    public static function change(Order $order, string $status): bool
    {
        $previous = DB::transaction(function () use ($order, $status) {
            // Two clicks at once are one change.
            $current = Order::lockForUpdate()->findOrFail($order->id);
            $previous = $current->status;
            if ($previous === $status) {
                return null;
            }
            if ($previous === 'cancelled' && $booking = $current->booking) {
                // Nobody books this person until the order has its time back.
                ClientUser::whereKey($booking->client_user_id)->lockForUpdate()->first();
                if ($booking->isTaken()) {
                    throw new OrderStatusRefused('Someone else has booked the time of this appointment since it was cancelled, so it stays cancelled.');
                }
            }
            $current->update(['status' => $status]);
            ActivityLog::log('order.status_changed', "Order #{$current->order_number} status: {$previous} → {$status}", $current);
            $current->settleStock();
            $current->settleCoupon();
            $current->settleGiftCard();
            if (in_array('cancelled', [$previous, $status], true)) {
                ProductSubscription::settle($current);
            }

            return $previous;
        });
        $order->refresh();
        if ($previous === null) {
            return false;
        }

        if ($order->customer?->email) {
            Mail::to($order->customer->email)->send(new OrderStatusChanged($order, app('tenant'), $previous));
        }

        return true;
    }
}
