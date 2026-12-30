<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** "Track my order", without an account: the order's number and the email it was placed with. */
class OrderTrackingController extends Controller
{
    public function show(Request $request)
    {
        return view('storefront.track-order', ['order' => null, 'number' => $request->string('order')->limit(50, '')->toString()]);
    }

    /** What the page then shows says nothing about where the order goes: a number and an email are easily passed on. */
    public function find(Request $request)
    {
        $data = $request->validate(['order_number' => 'required|string|max:50', 'email' => 'required|email|max:255']);
        $number = strtoupper(ltrim(trim($data['order_number']), '#'));
        $order = Order::where('order_number', $number)->whereRelation('customer', 'email', strtolower($data['email']))
            ->with('items.product', 'items.variant', 'returns', 'booking.product')->first();
        if (! $order) {
            // The same for a wrong number and a wrong email.
            throw ValidationException::withMessages(['order_number' => __('We found no order with this number and email. Both are in the email you got when you ordered.')]);
        }

        return view('storefront.track-order', ['order' => $order, 'number' => $order->order_number]);
    }
}
