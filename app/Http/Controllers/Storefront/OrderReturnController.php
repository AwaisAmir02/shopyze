<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Orders\Returns;
use Illuminate\Http\Request;

/** A signed-in customer asks to send goods back. */
class OrderReturnController extends Controller
{
    public function create(string $order)
    {
        return view('storefront.account.return', ['order' => $this->order($order)]);
    }

    public function store(Request $request, string $order, Returns $returns)
    {
        $data = $request->validate(['items' => 'required|array', 'items.*' => 'nullable|integer|min:0', 'reason' => 'required|string|max:1000']);
        $returns->open($this->order($order), $data['items'], $data['reason'], 'customer');

        return redirect()->route('storefront.account.index')->with('success', __('Your return request was sent. We will email you about it.'));
    }

    /** One of their own orders that they have received, with something left to return. */
    private function order(string $id): Order
    {
        $order = auth('customer')->user()->orders()->with('items.product', 'items.variant', 'returns')->findOrFail($id);
        abort_unless($order->customerMayReturn(), 404);

        return $order;
    }
}
