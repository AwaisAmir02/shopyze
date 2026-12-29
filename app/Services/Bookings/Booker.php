<?php

namespace App\Services\Bookings;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\ClientUser;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Services\Checkout\Bag;
use App\Services\Checkout\CartTotals;
use App\Services\Orders\OrderWriter;
use App\Support\Currency;
use App\Support\StoreTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Books a service: an order with an appointment, to be paid there. */
final class Booker
{
    /**
     * @param ClientUser|null $person null for whoever is free
     * @param array{name: string, email: string, phone: string, note: ?string} $contact
     * @return Order|null null when the time is no longer free
     */
    public static function book(Product $service, ?ClientUser $person, CarbonImmutable $start, array $contact, ?Customer $customer = null): ?Order
    {
        return DB::transaction(function () use ($service, $person, $start, $contact, $customer) {
            // Held until the booking is written: the next one for the same people waits here and then finds the time taken.
            $staff = $service->staff()->when($person, fn ($q) => $q->whereKey($person->id))->lockForUpdate()->get();
            $slots = Slots::of($service, $staff, $start->setTimezone(StoreTime::zone())->toDateString());
            $free = $staff->first(fn ($one) => collect($slots[$one->id] ?? [])->flatten()->contains(fn ($slot) => $slot->equalTo($start)));
            if (! $free) {
                return null;
            }

            $cart = [Bag::line($service, null, 1)];
            $totals = self::totals($service);
            $order = OrderWriter::write([
                'customer_id' => ($customer ?? OrderWriter::customer($contact['email'], $contact['name'], $contact['phone']))->id,
                'source' => Order::BOOKING,
                'subtotal' => $totals->subtotal,
                'shipping_cost' => 0,
                'tax_cost' => $totals->tax,
                'total' => $totals->total,
                'currency_code' => Currency::current(),
                'payment_status' => $totals->total > 0 ? 'pending' : 'paid',
                'shipping_address' => "{$contact['name']}\nPhone: {$contact['phone']}" . ($contact['note'] ? "\n{$contact['note']}" : ''),
            ], $cart);
            $booking = $order->booking()->create([
                'product_id' => $service->id, 'client_user_id' => $free->id, 'staff_name' => $free->name,
                'starts_at' => $start->utc(), 'ends_at' => $start->addMinutes((int) $service->duration_minutes)->utc(),
            ]);
            ActivityLog::log('booking.created', "Order #{$order->order_number} appointment: " . StoreTime::format($booking->starts_at) . " with {$free->name}", $order);

            return $order;
        }, attempts: 3);
    }

    /** The price with the tax of the store's own country: the customer comes to the store. */
    public static function totals(Product $service): CartTotals
    {
        return CartTotals::of([Bag::line($service, null, 1)], new ShippingMethod(['cost' => 0]), Currency::country());
    }
}
