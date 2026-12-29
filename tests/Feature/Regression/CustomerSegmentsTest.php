<?php

namespace Tests\Feature\Regression;

use App\Models\Customer;
use App\Models\CustomerSegment;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Tests\Support\StoreTestCase;

class CustomerSegmentsTest extends StoreTestCase
{
    private function customer(string $name, array $attrs = []): Customer
    {
        return Customer::create($attrs + ['name' => $name, 'email' => strtolower($name) . '@shop.test', 'password' => 'password']);
    }

    private function order(Customer $customer, float $total, string $day, array $attrs = []): void
    {
        $order = Order::create($attrs + ['customer_id' => $customer->id, 'order_number' => uniqid('O'), 'status' => 'completed', 'subtotal' => $total, 'total' => $total, 'payment_status' => 'paid', 'shipping_address' => 'x', 'currency_code' => 'USD']);
        $order->forceFill(['created_at' => Carbon::parse($day)])->save();
    }

    /** @return list<string> the names in the list */
    private function names(string $query): array
    {
        return $this->asOwner()->get($this->url("admin/customers?sort=name&{$query}"))->assertOk()->viewData('customers')->pluck('name')->all();
    }

    private function people(): void
    {
        $ayesha = $this->customer('Ayesha', ['tags' => 'VIP, wholesale']);
        $bilal = $this->customer('Bilal', ['tags' => 'VIPs']);
        $chand = $this->customer('Chand');
        $this->customer('Dua');
        $this->order($ayesha, 60, '2026-01-10');
        $this->order($ayesha, 60, '2026-02-10');
        $this->order($bilal, 500, '2026-01-31 23:30', ['payment_status' => 'pending']);
        $this->order($bilal, 90, '2026-03-01');
        $this->order($chand, 900, '2026-01-15', ['status' => 'cancelled']);
        $this->order($chand, 900, '2026-01-15', ['currency_code' => 'PKR']);
    }

    public function test_filters_alone_and_together(): void
    {
        $this->people();
        $this->assertSame(['Ayesha'], $this->names('tag=vip'));
        $this->assertSame(['Ayesha', 'Bilal'], $this->names('min_orders=2'));
        $this->assertSame(['Ayesha'], $this->names('min_spent=100'));
        $this->assertSame(['Ayesha', 'Bilal', 'Chand'], $this->names('from=2026-01-01&to=2026-01-31'));
        $this->assertSame([], $this->names('from=2026-01-01&to=2026-01-31&min_orders=2'));
        $this->assertSame(['Bilal'], $this->names('from=2026-02-15&min_spent=80'));
        // Nonsense in the address filters nothing.
        $this->assertCount(4, $this->names('min_orders=-1&min_spent=x&from=soon&tag[]=a'));
    }

    public function test_a_segment_is_saved_reopened_exported_and_deleted(): void
    {
        $this->people();
        $this->asOwner()->get($this->url('admin/customers?min_orders=2&tag=vip'))->assertSee('Save segment')->assertSee('Tagged vip · 2 orders or more');
        $this->post($this->url('admin/customers/segments'), ['name' => 'Best', 'min_orders' => 2, 'min_spent' => '', 'search' => 'x'])->assertSessionHasNoErrors();
        $segment = CustomerSegment::sole();
        $this->assertSame(['min_orders' => '2'], $segment->filters);

        $this->assertSame(['Ayesha', 'Bilal'], $this->names("segment={$segment->id}"));
        $this->order(Customer::where('name', 'Dua')->sole(), 5, '2026-01-01');
        $this->order(Customer::where('name', 'Dua')->sole(), 5, '2026-01-01');
        $this->assertSame(['Ayesha', 'Bilal', 'Dua'], $this->names("segment={$segment->id}"));
        $this->get($this->url('admin/customers/segments'))->assertSee('Best')->assertSee('3 customers');

        $csv = $this->get($this->url("admin/customers/export?segment={$segment->id}"))->assertOk()->assertDownload('best-' . now()->format('Y-m-d') . '.csv')->streamedContent();
        $this->assertStringContainsString('Ayesha,ayesha@shop.test,,"VIP, wholesale",2,120.00,2026-02-10,', $csv);
        $this->assertStringNotContainsString('Chand', $csv);

        $this->delete($this->url("admin/customers/segments/{$segment->id}"))->assertRedirect();
        $this->assertSame([0, 4], [CustomerSegment::count(), Customer::count()]);
    }

    public function test_a_segment_needs_a_name_of_its_own_and_a_filter(): void
    {
        $save = fn (array $data) => $this->asOwner()->from($this->url('admin/customers'))->post($this->url('admin/customers/segments'), $data);
        $save(['name' => 'All'])->assertSessionHas('error');
        $save(['min_orders' => 1])->assertSessionHasErrors('name');
        $save(['name' => 'Bad', 'from' => 'soon'])->assertSessionHasErrors('from');
        $save(['name' => 'One', 'min_orders' => 1])->assertSessionHasNoErrors();
        $save(['name' => 'One', 'min_orders' => 2])->assertSessionHasErrors('name');
        $this->assertSame(1, CustomerSegment::count());
    }

    public function test_another_stores_segment_and_customers_stay_theirs(): void
    {
        [$other] = $this->makeStore('other');
        $theirs = CustomerSegment::create(['tenant_id' => $other->id, 'name' => 'Theirs', 'filters' => ['min_orders' => '1']]);
        app()->instance('tenant', $this->tenant);
        $this->asOwner()->get($this->url("admin/customers?segment={$theirs->id}"))->assertNotFound();
        $this->get($this->url("admin/customers/export?segment={$theirs->id}"))->assertNotFound();
        $this->delete($this->url("admin/customers/segments/{$theirs->id}"))->assertNotFound();
    }

    public function test_tags_are_set_on_the_profile_and_only_the_store_sees_them(): void
    {
        $customer = $this->customer('Ayesha', ['note' => 'Calls first']);
        $this->asOwner()->put($this->url("admin/customers/{$customer->id}"), ['tags' => 'VIP,  vip , Lahore'])->assertSessionHasNoErrors();
        $this->assertSame(['VIP, Lahore', 'Calls first'], [$customer->fresh()->tags, $customer->fresh()->note]);
        $this->get($this->url('admin/customers'))->assertSee('Lahore');
        $this->assertArrayNotHasKey('tags', $customer->fresh()->toArray());
        $this->put($this->url("admin/customers/{$customer->id}"), ['tags' => str_repeat('a', 41)])->assertSessionHasErrors('tags');
    }
}
