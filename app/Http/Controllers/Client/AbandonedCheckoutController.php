<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\AbandonedCheckout;
use App\Models\ActivityLog;

/** Shoppers who gave their email at checkout and left without ordering. */
class AbandonedCheckoutController extends Controller
{
    public function index()
    {
        return view('client.orders.abandoned', [
            'checkouts' => AbandonedCheckout::where(fn ($q) => $q->abandoned())->with('order')->latest('last_active_at')->latest('id')->paginate(20),
        ]);
    }

    public function remind(AbandonedCheckout $checkout)
    {
        if ($problem = $checkout->reminderProblem()) {
            return back()->with('error', $problem);
        }

        $checkout->remind();
        ActivityLog::log('checkout.reminded', "Reminded {$checkout->email} of their bag", $checkout);

        return back()->with('success', "Reminder sent to {$checkout->email}.");
    }

    public function destroy(AbandonedCheckout $checkout)
    {
        $checkout->delete();

        return back()->with('success', 'Removed from the list.');
    }
}
