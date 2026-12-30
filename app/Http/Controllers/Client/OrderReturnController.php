<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Services\Orders\Returns;
use Illuminate\Http\Request;

class OrderReturnController extends Controller
{
    public function __construct(private readonly Returns $returns)
    {
    }

    /** The store opens a return itself, for a customer who called. */
    public function store(Request $request, Order $order)
    {
        $data = $request->validate(['items' => 'required|array', 'items.*' => 'nullable|integer|min:0', 'reason' => 'required|string|max:1000']);
        $this->returns->open($order, $data['items'], $data['reason'], 'staff');

        return $this->back($order->id, 'Return opened. Approve it to go on.');
    }

    public function answer(Request $request, OrderReturn $return)
    {
        $data = $request->validate(['answer' => 'required|in:approve,reject', 'note' => 'nullable|string|max:1000']);
        $done = $this->returns->answer($return, $data['answer'] === 'approve', $data['note'] ?? null);

        return $this->back($return->order_id, $data['answer'] === 'approve' ? 'Return approved.' : 'Return rejected.', $done);
    }

    public function refund(Request $request, OrderReturn $return)
    {
        $data = $request->validate(['refund_amount' => 'required|numeric|min:0|max:99999999', 'restock' => 'nullable|boolean']);
        $done = $this->returns->refund($return, round((float) $data['refund_amount'], 2), $request->boolean('restock'), $request->boolean('by_hand'));

        return $this->back($return->order_id, 'Return completed.', $done);
    }

    private function back(int $order, string $message, bool $done = true)
    {
        return redirect()->route('client.orders.show', $order)
            ->with($done ? 'success' : 'error', $done ? $message : 'This return was already changed. Here is how it is now.');
    }
}
