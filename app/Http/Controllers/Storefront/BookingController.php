<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Mail\Bookings\BookingConfirmed;
use App\Mail\Orders\NewOrder;
use App\Models\Product;
use App\Plugins\StorePlugins;
use App\Services\Bookings\Booker;
use App\Services\Bookings\Slots;
use App\Services\Storefront\ShopEvent;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/** Appointments for service products, from their page. */
class BookingController extends Controller
{
    /** The free times, for the calendar: {"2027-01-04": [[1799000000, "9:30 AM"], ...]}. ?staff= is one person's. */
    public function slots(Request $request, string $slug)
    {
        $service = $this->service($slug);
        $staff = $request->filled('staff') ? $service->staff->where('id', (int) $request->query('staff'))->values() : $service->staff;
        $days = [];
        foreach (Slots::of($service, $staff) as $person) {
            foreach ($person as $date => $starts) {
                foreach ($starts as $start) {
                    $days[$date][$start->getTimestamp()] = [$start->getTimestamp(), $start->format('g:i A')];
                }
            }
        }
        ksort($days);

        return response()->json(['days' => (object) array_map(function ($times) {
            ksort($times);

            return array_values($times);
        }, $days)])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, StorePlugins $plugins, string $slug)
    {
        $service = $this->service($slug);
        $data = $request->validate([
            'start' => 'required|integer|min:0|max:99999999999',
            'staff' => 'nullable|integer',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:50',
            'note' => 'nullable|string|max:500',
        ], ['start.required' => __('Choose a day and a time.')]);
        $person = ! empty($data['staff']) ? $service->staff->firstWhere('id', (int) $data['staff']) : null;
        abort_if(! empty($data['staff']) && ! $person, 404);

        $order = Booker::book($service, $person, CarbonImmutable::createFromTimestampUTC($data['start']), [
            'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'], 'note' => $data['note'] ?? null,
        ], auth('customer')->user());
        if (! $order) {
            return back()->withInput()->with('error', __('Sorry, this time was just taken. Please choose another one.'));
        }

        Mail::to($data['email'])->send(new BookingConfirmed($order, app('tenant')));
        NewOrder::tell($order, app('tenant'));
        session()->push(CheckoutController::PLACED_ORDERS, $order->id);

        return redirect()->route('storefront.checkout.confirmation', $order->order_number)->with('plugin_events', $plugins->tell(fn () => ShopEvent::orderPlaced($order)));
    }

    private function service(string $slug): Product
    {
        return Product::where('slug', $slug)->where('status', 'active')->where('product_type', Product::SERVICE)->with('staff', 'images')->firstOrFail();
    }
}
