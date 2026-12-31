<?php

namespace Tests\Feature\Sales;

use App\Mail\Bookings\BookingConfirmed;
use App\Mail\Orders\NewOrder;
use App\Models\Booking;
use App\Models\Category;
use App\Models\ClientUser;
use App\Models\Order;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Tests\Support\StoreTestCase;

/** Services that are booked for a time with a member of staff. */
class BookingTest extends StoreTestCase
{
    private Product $service;

    protected function setUp(): void
    {
        parent::setUp();
        // A Monday, 08:00 in Karachi.
        $this->travelTo(CarbonImmutable::parse('2027-01-04 03:00', 'UTC'));
        $this->tenant->update(['timezone' => 'Asia/Karachi', 'currency_code' => 'PKR']);
        $this->service = Product::create(['category_id' => Category::first()->id, 'name' => 'Haircut', 'slug' => 'haircut', 'price' => 500, 'sku' => 'CUT', 'status' => 'active',
            'product_type' => 'service', 'duration_minutes' => 60, 'stock_qty' => 0]);
        $this->service->staff()->attach($this->owner);
        $this->hours($this->owner, 1, '09:00', '12:30');
    }

    private function hours(ClientUser $person, int $weekday, string $from, string $to): void
    {
        $person->hours()->create(['weekday' => $weekday, 'starts_at' => $from, 'ends_at' => $to]);
    }

    private function times(string $day, string $query = ''): array
    {
        return array_column($this->getJson($this->url("product/haircut/times{$query}"))->assertOk()->json('days')[$day] ?? [], 1);
    }

    private function at(string $time): int
    {
        return CarbonImmutable::parse($time, 'Asia/Karachi')->getTimestamp();
    }

    private function book(string $time, array $more = [])
    {
        return $this->from($this->url('product/haircut'))->post($this->url('product/haircut/book'),
            $more + ['start' => $this->at($time), 'name' => 'Sara', 'email' => 'Sara@example.test', 'phone' => '0300 1234567', 'note' => 'Short please']);
    }

    public function test_only_free_times_within_the_opening_hours_are_offered(): void
    {
        $this->assertSame(['9:00 AM', '10:00 AM', '11:00 AM'], $this->times('2027-01-04'));
        $this->assertSame([], $this->times('2027-01-05'));
        $this->assertSame(['9:00 AM', '10:00 AM', '11:00 AM'], $this->times('2027-03-01'));
        $this->assertSame([], $this->times('2027-03-08'), 'more than 60 days ahead');

        $this->travelTo(CarbonImmutable::parse('2027-01-04 08:01', 'Asia/Karachi'));
        $this->assertSame(['10:00 AM', '11:00 AM'], $this->times('2027-01-04'), 'an hour of notice');

        $this->owner->timeOff()->create(['from_date' => '2027-01-10', 'to_date' => '2027-01-11']);
        $this->assertSame([], $this->times('2027-01-11'));
        $this->assertCount(3, $this->times('2027-01-18'));

        $this->service->update(['status' => 'inactive']);
        $this->getJson($this->url('product/haircut/times'))->assertNotFound();
    }

    public function test_booking_makes_an_order_with_an_appointment_and_tells_the_customer(): void
    {
        $this->shop('product/haircut')->assertOk()->assertSee('data-booking', false)->assertSee('disabled data-month="1"', false)->assertSee('1 h, by appointment')->assertDontSee('Add to Shopping Bag')->assertDontSee('Out of Stock');

        $response = $this->book('2027-01-04 10:00');
        $order = Order::sole();
        $response->assertRedirect($this->url("checkout/confirmation/{$order->order_number}"));
        $this->assertSame(['booking', 500.0, 'pending', 'pending', null], [$order->source, (float) $order->total, $order->status, $order->payment_status, $order->shipping_method]);
        $this->assertSame('0300 1234567', $order->phone());
        $this->assertSame('2027-01-04 05:00', $order->booking->starts_at->format('Y-m-d H:i'));
        $this->assertSame(0, $this->service->fresh()->stock_qty);
        $this->get($this->url("checkout/confirmation/{$order->order_number}"))->assertOk()->assertSee('You are booked!')->assertSee('Mon, Jan 4, 2027 at 10:00 AM')->assertDontSee('on Delivery')->assertDontSee('Shipping To');
        Mail::assertQueued(NewOrder::class, 1);
        Mail::assertQueued(BookingConfirmed::class, function ($mail) {
            $mail->assertSeeInHtml('Mon, Jan 4, 2027 at 10:00 AM')->assertSeeInHtml('Haircut (1 h)');

            return $mail->hasTo('Sara@example.test');
        });

        $this->assertSame(['9:00 AM', '11:00 AM'], $this->times('2027-01-04'));
        $this->asOwner()->get($this->url('admin/bookings'))->assertOk()->assertSee('Haircut')->assertSee('10:00 AM')->assertSee('Sara');
        $this->get($this->url('admin/bookings?when=past'))->assertOk()->assertDontSee('Haircut');
        $this->get($this->url("admin/orders/{$order->id}"))->assertOk()->assertSee('Appointment')->assertDontSee('Packing slip')->assertDontSee('Tracking Number');
    }

    public function test_a_time_is_given_once(): void
    {
        $this->book('2027-01-04 10:00');
        foreach (['2027-01-04 10:00', '2027-01-04 09:30', '2027-01-04 12:00', '2027-01-05 10:00', '2026-12-28 10:00'] as $time) {
            $this->book($time)->assertRedirect($this->url('product/haircut'))->assertSessionHas('error');
        }
        $this->assertSame(1, Order::count());

        // Another service of the same person can't overlap it either.
        $other = $this->service->replicate()->fill(['slug' => 'beard', 'sku' => 'BEARD', 'duration_minutes' => 90]);
        $other->save();
        $other->staff()->attach($this->owner);
        $this->post($this->url('product/beard/book'), ['start' => $this->at('2027-01-04 09:00'), 'name' => 'A', 'email' => 'a@example.test', 'phone' => '1'])->assertSessionHas('error');
        $this->assertSame(1, Booking::count());
    }

    public function test_anyone_who_is_free_or_one_person(): void
    {
        $staff = $this->makeStaff();
        $this->service->staff()->attach($staff);
        $this->hours($staff, 1, '10:00', '11:00');

        $this->assertSame(['10:00 AM'], $this->times('2027-01-04', "?staff={$staff->id}"));
        $this->book('2027-01-04 10:00');
        $this->assertSame(['9:00 AM', '10:00 AM', '11:00 AM'], $this->times('2027-01-04'), 'the second person still is');
        $this->book('2027-01-04 10:00', ['staff' => $this->owner->id])->assertSessionHas('error');
        $this->book('2027-01-04 10:00');
        $this->assertSame(['Owner', 'Staff'], Booking::orderBy('id')->pluck('staff_name')->all());
        $this->book('2027-01-04 11:00', ['staff' => 999999])->assertNotFound();

        $this->asOwner()->delete($this->url("admin/staff/{$staff->id}"))->assertSessionHas('error');
        $this->assertSame([null, 'Staff'], [Booking::latest('id')->first()->client_user_id, Booking::latest('id')->first()->staff_name]);
    }

    public function test_a_cancelled_appointment_frees_its_time_and_comes_back_only_if_it_still_is(): void
    {
        $this->book('2027-01-04 10:00');
        $first = Order::sole();
        $set = fn (string $status) => $this->asOwner()->put($this->url("admin/orders/{$first->id}"), ['status' => $status, 'payment_status' => 'pending']);

        $set('cancelled');
        $this->assertCount(3, $this->times('2027-01-04'));
        $set('pending')->assertSessionMissing('error');
        $this->assertCount(2, $this->times('2027-01-04'));

        $set('cancelled');
        $this->book('2027-01-04 10:00', ['email' => 'b@example.test'])->assertSessionMissing('error');
        $set('processing')->assertSessionHas('error');
        $this->asOwner()->post($this->url('admin/orders/bulk'), ['ids' => [$first->id], 'status' => 'completed'])->assertSessionHas('error');
        $this->assertSame('cancelled', $first->fresh()->status);
    }

    public function test_services_never_go_into_the_bag(): void
    {
        $this->post($this->url('cart/add'), ['product_id' => $this->service->id, 'qty' => 1])->assertSessionHas('error')->assertSessionMissing('cart');

        $goods = Product::where('product_type', 'physical')->firstOrFail();
        $this->post($this->url('cart/add'), ['product_id' => $goods->id, 'qty' => 1]);
        $goods->update(['product_type' => 'service', 'duration_minutes' => 30]);
        $this->post($this->url('checkout/place'), ['email' => 'a@example.test', 'name' => 'A', 'phone' => '1', 'address' => 'B', 'country_code' => 'PK',
            'shipping_method_id' => \App\Models\ShippingMethod::first()->id])->assertRedirect($this->url('cart'))->assertSessionHas('error');
        $this->assertSame(0, Order::count());
    }

    public function test_the_owner_makes_a_service_and_sets_opening_hours(): void
    {
        $form = ['name' => 'Massage', 'price' => '900', 'sku' => 'MAS', 'category_id' => Category::first()->id, 'status' => 'active', 'product_type' => 'service'];
        $this->asOwner()->post($this->url('admin/products'), $form)->assertSessionHasErrors(['duration_minutes', 'staff_ids']);
        [, $stranger] = $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        $this->asOwner()->post($this->url('admin/products'), $form + ['duration_minutes' => 45, 'staff_ids' => [$stranger->id]])->assertSessionHasErrors('staff_ids.0');
        $this->post($this->url('admin/products'), $form + ['duration_minutes' => 45, 'staff_ids' => [$this->owner->id]])->assertSessionHasNoErrors();
        $massage = Product::where('sku', 'MAS')->sole();
        $this->assertTrue($massage->isService());
        $this->get($this->url('admin/products'))->assertOk()->assertSee('Service · 45 min');
        $this->get($this->url("admin/products/{$massage->id}/edit"))->assertOk()->assertSee('Who does it');
        $this->post($this->url("admin/products/{$massage->id}/duplicate"));
        $this->assertCount(1, Product::latest('id')->first()->staff);

        $goods = Product::where('product_type', 'physical')->firstOrFail();
        $goods->variants()->create(['name' => 'Size', 'value' => 'L', 'stock_qty' => 1]);
        $this->put($this->url("admin/products/{$goods->id}"), $form + ['duration_minutes' => 45, 'staff_ids' => [$this->owner->id]])->assertSessionHasErrors('product_type');

        $this->get($this->url('admin/availability'))->assertOk()->assertSee('09:00');
        $hours = $this->url("admin/availability/{$this->owner->id}/hours");
        $day = fn (...$parts) => ['hours' => [2 => array_map(fn ($part) => ['from' => $part[0], 'to' => $part[1]], $parts)]];
        $this->put($hours, $day(['09:00', '']))->assertSessionHasErrors();
        $this->put($hours, $day(['12:00', '09:00']))->assertSessionHasErrors('hours');
        $this->put($hours, $day(['09:00', '12:00'], ['11:00', '13:00']))->assertSessionHasErrors('hours');
        $this->put($hours, $day(['14:00', '15:00'], ['09:00', '10:00']))->assertSessionHasNoErrors();
        $this->assertSame(['9:00 AM', '2:00 PM'], $this->times('2027-01-05'));
        $this->assertSame([], $this->times('2027-01-04'));
        $this->put($this->url("admin/availability/{$this->owner->id}/time-off"), ['rows' => [['from' => '2027-01-05', 'to' => '2027-01-04']]])->assertSessionHasErrors();
        $this->put($this->url("admin/availability/{$this->owner->id}/time-off"), ['rows' => [['from' => '2027-01-05', 'to' => '2027-01-05']]])->assertSessionHasNoErrors();
        $this->assertSame([], $this->times('2027-01-05'));
        $this->put($this->url('admin/availability/timezone'), ['timezone' => 'Mars/Base'])->assertSessionHasErrors('timezone');
        $this->put($this->url("admin/availability/{$stranger->id}/hours"), $day(['09:00', '10:00']))->assertNotFound();
    }
}
