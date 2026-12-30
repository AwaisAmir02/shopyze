<?php

namespace Tests\Feature\Sales;

use App\Models\Admin;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use Tests\Support\StoreTestCase;

/** Several stores of one owner: Organization and everything around it. */
class OrganizationTest extends StoreTestCase
{
    private function asAdmin(): static
    {
        return $this->actingAs(Admin::firstOrCreate(['email' => 'super@a.test'], ['name' => 'Super', 'password' => 'password']), 'admin');
    }

    public function test_a_store_belongs_to_no_organization_until_there_is_one(): void
    {
        $this->assertNull($this->tenant->organization);
        $this->assertSame(0, Subscription::sole()->discount_percent);

        $organization = Organization::create(['name' => 'Acme', 'owner_name' => 'Owner', 'owner_email' => 'owner@acme.test', 'primary_tenant_id' => $this->tenant->id]);
        [$other] = $this->makeStore('other');
        $other->update(['organization_id' => $organization->id]);
        $this->tenant->update(['organization_id' => $organization->id]);

        $this->assertSame(['Acme', 'Other'], $organization->tenants->pluck('name')->all());
        $this->assertTrue($organization->primaryTenant->is($this->tenant));
        $this->assertTrue($this->tenant->refresh()->organization->is($organization));

        // The stores outlive the organization.
        $organization->delete();
        $this->assertNull($other->refresh()->organization_id);
    }

    public function test_the_super_admin_sets_the_discount_for_extra_stores(): void
    {
        $this->assertSame(20, PlatformSetting::extraStoreDiscount());
        $save = fn (mixed $percent) => $this->put('http://localhost/admin/plans/extra-store-discount', ['extra_store_discount' => $percent]);
        $save(50)->assertRedirect('http://localhost/admin/login');

        $this->asAdmin();
        $save(35)->assertRedirect('http://localhost/admin/plans')->assertSessionHas('success');
        $this->get('http://localhost/admin/plans')->assertOk()->assertSee('Discount for extra stores')->assertSee('value="35"', false);
        foreach ([-1, 101, 2.5, 'abc', ''] as $bad) {
            $save($bad)->assertSessionHasErrors('extra_store_discount');
        }
        $this->assertSame(35, PlatformSetting::extraStoreDiscount());
        $save(0)->assertSessionHasNoErrors();
        $this->assertSame(0, PlatformSetting::extraStoreDiscount());
    }

    public function test_the_super_admin_says_which_plans_allow_more_stores(): void
    {
        $plan = $this->tenant->plan;
        $data = ['name' => 'Big', 'price' => 99, 'billing_cycle' => 'monthly', 'max_products' => 100, 'custom_domain_allowed' => 1];
        $this->asAdmin()->put("http://localhost/admin/plans/{$plan->id}", $data)->assertSessionHasErrors('allows_extra_stores');
        $this->put("http://localhost/admin/plans/{$plan->id}", $data + ['allows_extra_stores' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($plan->refresh()->allows_extra_stores);
        $this->get("http://localhost/admin/plans/{$plan->id}/edit")->assertOk()->assertSee('More Stores for the Same Owner');
        $this->get('http://localhost/admin/plans')->assertSee('Owner Can Add More Stores');

        $this->post('http://localhost/admin/plans', $data + ['allows_extra_stores' => 0])->assertSessionHasNoErrors();
        $this->assertFalse(Plan::latest('id')->first()->allows_extra_stores);
        $this->get('http://localhost/admin/plans/create')->assertOk()->assertSee('More Stores for the Same Owner');
    }
}
