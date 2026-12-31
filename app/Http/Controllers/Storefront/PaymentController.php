<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Mail\Orders\NewOrder;
use App\Mail\Orders\OrderPlaced;
use App\Models\Order;
use App\Plugins\StorePlugins;
use App\Services\Orders\OnlinePayments;
use App\Services\Storefront\ShopEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Paying an order online that has been placed. For whoever placed it. */
class PaymentController extends Controller
{
    public function __construct(private OnlinePayments $payments)
    {
    }

    /** Where the shopper pays again, or chooses cash. */
    public function show(string $orderNumber)
    {
        $order = $this->order($orderNumber);
        if ($order->payment_status === 'paid' || $order->payment_method !== Order::ONLINE) {
            return redirect()->route('storefront.checkout.confirmation', $orderNumber);
        }

        return view('storefront.checkout.pay', ['order' => $order, 'offered' => OnlinePayments::isOffered(app('tenant'))]);
    }

    public function start(string $orderNumber)
    {
        $order = $this->order($orderNumber);
        $back = redirect()->route('storefront.checkout.pay', $orderNumber);
        if (! $order->awaitsOnlinePayment() || ! OnlinePayments::isOffered(app('tenant'))) {
            return $back;
        }
        try {
            // They may have paid already, in another tab.
            $this->payments->confirm($order);

            return $order->awaitsOnlinePayment() ? redirect()->away($this->payments->start($order, route('storefront.checkout.paid', $orderNumber))) : $back;
        } catch (Throwable $e) {
            report($e);

            return $back->with('error', __('The payment page could not be opened. Please try again in a moment.'));
        }
    }

    /** Back from Safepay, whether or not they paid. */
    public function returned(StorePlugins $plugins, string $orderNumber)
    {
        $order = $this->order($orderNumber);
        try {
            $this->payments->confirm($order);
        } catch (Throwable $e) {
            report($e); // the webhook or the scheduled check will say
        }
        if ($order->payment_status !== 'paid') {
            return redirect()->route('storefront.checkout.pay', $orderNumber)
                ->with('error', __('We have not received your payment yet. If you just paid, reload this page in a minute. Otherwise you can try again.'));
        }

        return $this->placed($order, $plugins, __('Thank you, your payment was received.'));
    }

    /** Pay in cash after all. */
    public function cash(StorePlugins $plugins, string $orderNumber)
    {
        $order = $this->order($orderNumber);
        try {
            $this->payments->confirm($order);
        } catch (Throwable $e) {
            report($e);
        }
        $changed = DB::transaction(function () use ($order) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            return $order->awaitsOnlinePayment() && $order->update(['payment_method' => null]);
        });
        if (! $changed) {
            return redirect()->route('storefront.checkout.pay', $orderNumber);
        }
        $order->refresh();
        if ($order->customer?->email) {
            Mail::to($order->customer->email)->send(new OrderPlaced($order, app('tenant')));
        }
        NewOrder::tell($order, app('tenant'));

        return $this->placed($order, $plugins, __('Order placed successfully!'));
    }

    /** The confirmation page; the first time the store's plugins hear of the order. */
    private function placed(Order $order, StorePlugins $plugins, string $message)
    {
        $redirect = redirect()->route('storefront.checkout.confirmation', $order->order_number)->with('success', $message);
        if (in_array($order->id, session('told_orders', []), true)) {
            return $redirect;
        }
        session()->push('told_orders', $order->id);

        return $redirect->with('plugin_events', $plugins->tell(fn () => ShopEvent::orderPlaced($order)));
    }

    private function order(string $orderNumber): Order
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        abort_unless(in_array($order->id, session()->get(CheckoutController::PLACED_ORDERS, []), true) || auth('customer')->user()?->is($order->customer), 404);

        return $order;
    }
}
