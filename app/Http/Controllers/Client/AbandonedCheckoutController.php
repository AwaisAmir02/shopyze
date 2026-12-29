<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Mail\Orders\CheckoutReminder;
use App\Models\AbandonedCheckout;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Mail;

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

        $checkout->update(['reminders' => $checkout->reminders + 1, 'reminded_at' => now()]);
        $lines = array_map(fn ($line) => [
            'name' => $line['name'] . ($line['variant_name'] ? " ({$line['variant_name']})" : ''),
            'qty' => (int) $line['qty'],
            'price' => $checkout->money($line['price'] * $line['qty']),
        ], array_values($checkout->cart));
        Mail::to($checkout->email)->send(new CheckoutReminder(app('tenant'), $lines, route('storefront.checkout.resume', $checkout->token)));
        ActivityLog::log('checkout.reminded', "Reminded {$checkout->email} of their bag", $checkout);

        return back()->with('success', "Reminder sent to {$checkout->email}.");
    }

    public function destroy(AbandonedCheckout $checkout)
    {
        $checkout->delete();

        return back()->with('success', 'Removed from the list.');
    }
}
