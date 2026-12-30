<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerController extends Controller
{
    /**
     * Show customer account dashboard with order history.
     */
    public function index()
    {
        $customer = Auth::guard('customer')->user();
        $orders = $customer->orders()->with('items', 'returns', 'booking.product')->orderBy('created_at', 'desc')->paginate(10);

        return view('storefront.account.index', compact('customer', 'orders'));
    }

    public function invoice(string $order)
    {
        return view('orders.invoice', ['order' => Auth::guard('customer')->user()->orders()->with('items.product', 'items.variant')->findOrFail($order)]);
    }
}
