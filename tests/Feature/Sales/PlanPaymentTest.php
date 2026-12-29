<?php

namespace Tests\Feature\Sales;

use App\Models\Admin;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use Tests\Support\StoreTestCase;

/** Super admin: writing down what a store paid for its plan. */
class PlanPaymentTest extends StoreTestCase
{
    private function central(string $method, string $path, array $data = [])
    {
        app()->forgetInstance('tenant');
        $admin = Admin::firstOrCreate(['email' => 'super@example.test'], ['name' => 'Super', 'password' => 'password']);
        $response = $this->actingAs($admin, 'admin')->call($method, "http://localhost/admin{$path}", $data);
        app()->instance('tenant', $this->tenant);

        return $response;
    }

    private function save(array $data = [])
    {
        $subscription = Subscription::where('tenant_id', $this->tenant->id)->sole();

        return $this->central('PUT', "/subscriptions/{$subscription->id}", $data + [
            'plan_id' => $subscription->plan_id, 'status' => 'active', 'ends_at' => now()->addMonth()->toDateString(), 'is_trial' => '0', 'paid_currency' => 'PKR',
        ]);
    }

    public function test_a_recorded_payment_is_on_the_invoices_the_dashboard_and_the_stores_billing_page(): void
    {
        $this->save(['paid_amount' => '2800', 'paid_reference' => 'HBL-77'])->assertRedirect('http://localhost/admin/subscriptions')
            ->assertSessionHas('success', fn ($message) => str_contains($message, 'Rs 2,800.00'));
        $this->save(['paid_amount' => '10', 'paid_currency' => 'USD']);
        $invoice = SubscriptionInvoice::oldest('id')->first();
        $this->assertSame(['2800.00', 'PKR', 'manual', 'HBL-77', 'paid'], array_values($invoice->only('amount', 'currency', 'gateway', 'transaction_id', 'status')));
        $this->assertNotNull($invoice->paid_at);

        $this->flushSession();
        $this->central('GET', '')->assertSeeInOrder(['$10.00', 'Rs 2,800.00']);
        $this->central('GET', '/invoices')->assertSee('Rs 2,800.00')->assertSee('$10.00')->assertSee('HBL-77')->assertDontSee('$2,800.00');
        $this->asOwner()->get($this->url('admin/billing'))->assertSee('Rs 2,800.00')->assertSee('HBL-77');
    }

    public function test_changing_a_subscription_without_a_payment_records_none(): void
    {
        $this->save()->assertSessionHasNoErrors();
        $this->save(['paid_amount' => '', 'is_trial' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('subscription_invoices', 0);
    }

    public function test_bad_payments_change_nothing(): void
    {
        $before = Subscription::where('tenant_id', $this->tenant->id)->sole()->getAttributes();
        foreach ([['paid_amount' => '0'], ['paid_amount' => '-5'], ['paid_amount' => 'x'], ['paid_amount' => '1.234'], ['paid_amount' => '500', 'is_trial' => '1']] as $data) {
            $this->save($data)->assertSessionHasErrors('paid_amount');
        }
        $this->save(['paid_amount' => '5', 'paid_currency' => 'XYZ'])->assertSessionHasErrors('paid_currency');
        $this->assertDatabaseCount('subscription_invoices', 0);
        $this->assertSame($before, Subscription::where('tenant_id', $this->tenant->id)->sole()->getAttributes());
    }

    public function test_a_second_click_is_not_a_second_payment_but_next_months_is(): void
    {
        $this->save(['paid_amount' => '2800']);
        $this->save(['paid_amount' => '2800'])->assertSessionHas('success', fn ($message) => str_contains($message, 'not counted twice'));
        $this->assertDatabaseCount('subscription_invoices', 1);
        $this->travel(1)->month();
        $this->save(['paid_amount' => '2800']);
        $this->assertDatabaseCount('subscription_invoices', 2);
    }

    public function test_a_payment_recorded_by_mistake_is_cancelled_and_no_longer_counts(): void
    {
        $this->save(['paid_amount' => '9999']);
        $invoice = SubscriptionInvoice::sole();
        $this->central('POST', "/invoices/{$invoice->id}/cancel")->assertRedirect('http://localhost/admin/invoices')->assertSessionHas('success');
        $this->flushSession();
        $this->central('GET', '')->assertDontSee('9,999');
        $this->central('GET', '/invoices')->assertSee('Cancelled')->assertDontSee("invoices/{$invoice->id}/cancel", false);
        $this->central('POST', "/invoices/{$invoice->id}/cancel")->assertSessionHas('error');

        $gateways = SubscriptionInvoice::create(['subscription_id' => $invoice->subscription_id, 'amount' => 5, 'gateway' => 'stripe', 'status' => 'paid']);
        $this->central('POST', "/invoices/{$gateways->id}/cancel")->assertSessionHas('error');
        $this->assertSame(['paid', 'USD'], array_values($gateways->fresh()->only('status', 'currency')));
    }

    public function test_only_the_super_admin(): void
    {
        $invoice = SubscriptionInvoice::create(['subscription_id' => Subscription::where('tenant_id', $this->tenant->id)->sole()->id, 'amount' => 5, 'gateway' => 'manual', 'status' => 'paid']);
        $this->post("http://localhost/admin/invoices/{$invoice->id}/cancel")->assertRedirect('http://localhost/admin/login');
        $this->asOwner()->post($this->url("admin/invoices/{$invoice->id}/cancel"))->assertNotFound();
        $this->assertSame('paid', $invoice->fresh()->status);
    }
}
