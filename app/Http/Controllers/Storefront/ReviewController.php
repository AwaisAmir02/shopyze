<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductReview;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Reviews by who bought it: the signed link of the email (ReviewRequest) is the key to an order's products. */
class ReviewController extends Controller
{
    public function show(string $order)
    {
        $order = $this->order($order);

        return view('storefront.review', [
            'products' => $order->toReview(),
            'reviews' => ProductReview::where('customer_id', $order->customer_id)->get()->keyBy('product_id'),
            'name' => Str::limit(Str::before(trim($order->customer->name), ' '), 60, ''),
            'url' => request()->fullUrl(),
        ]);
    }

    public function store(Request $request, string $order)
    {
        $order = $this->order($order);
        $data = $request->validate([
            'product_id' => ['required', Rule::in($order->toReview()->modelKeys())],
            'rating' => 'required|integer|between:1,5',
            'name' => 'required|string|max:60',
            'body' => 'nullable|string|max:2000',
        ], ['rating.required' => __('Choose from 1 to 5 stars.')]);
        // A changed review is looked at again.
        $isShown = app('tenant')->auto_approve_reviews;
        ProductReview::updateOrCreate(
            ['product_id' => $data['product_id'], 'customer_id' => $order->customer_id],
            ['order_id' => $order->id, 'name' => $data['name'], 'rating' => $data['rating'], 'body' => $data['body'] ?? null, 'status' => $isShown ? ProductReview::APPROVED : ProductReview::PENDING],
        );

        return redirect()->to($request->fullUrl())->with('success', __('Thank you for your review!') . ($isShown ? '' : ' ' . __('It appears once the store has read it.')));
    }

    private function order(string $id): Order
    {
        return Order::where('status', '!=', 'cancelled')->whereHas('customer')->with('customer')->findOrFail($id);
    }
}
