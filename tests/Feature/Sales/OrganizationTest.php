<?php

namespace Tests\Feature\Sales;

use App\Mail\Tenants\StoreProvisioned;
use App\Models\Admin;
use App\Models\ClientUser;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\TenantProvisioner;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\Support\StoreTestCase;

/** Several stores of one owner: Organization and everything around it. */
class OrganizationTest extends StoreTestCase
{
    private function asAdmin(): static
    {
        return $this->actingAs(Admin::firstOrCreate(['email' => 'super@a.test'], ['name' => 'Super', 'password' => 'password']), 'admin');
    }

    private function organization(): Organization
    {
        $organization = Organization::create(['name' => 'Acme', 'owner_name' => 'Owner', 'owner_email' => $this->owner->email, 'primary_tenant_id' => $this->tenant->id]);
        $this->tenant->update(['organization_id' => $organization->id]);

        return $organization;
    }

    /** @return array{0: Tenant, 1: ClientUser} one more store of the owner */
    private function extraStore(Organization $organization, string $name, ?Plan $plan = null, ?int $trialDays = null, ?string $slug = null): array
    {
        return app(TenantProvisioner::class)->provision($name, $slug, $plan ?? $this->tenant->plan, 'Owner', $this->owner->email, 'password', $trialDays, $organization);
    }

    private function subscriptionOf(Tenant $store): Subscription
    {
        return Subscription::withoutGlobalScopes()->where('tenant_id', $store->id)->sole();
    }

    private function passwordOf(ClientUser $user): string
    {
        return ClientUser::withoutGlobalScopes()->findOrFail($user->id)->password;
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

    public function test_a_new_store_joins_the_organization_at_the_discount_of_that_moment(): void
    {
        $organization = $this->organization();
        [$second, $owner] = $this->extraStore($organization, 'Second', trialDays: 14);
        $this->assertTrue($second->organization->is($organization));
        $this->assertSame('second', $second->slug);
        $this->assertSame($this->owner->email, $owner->email);
        $this->assertTrue($owner->isOwner());
        $this->assertSame([20, true], [$this->subscriptionOf($second)->discount_percent, $this->subscriptionOf($second)->is_trial]);
        $this->assertSame(0, $this->subscriptionOf($this->tenant)->discount_percent);
        Mail::assertQueued(StoreProvisioned::class, fn ($mail) => $mail->tenant->is($second) && str_contains($mail->render(), 'the same password as in your other stores'));

        PlatformSetting::updateOrCreate(['key' => PlatformSetting::EXTRA_STORE_DISCOUNT], ['value' => '35']);
        [$third] = $this->extraStore($organization, 'Third');
        $this->assertSame(35, $this->subscriptionOf($third)->discount_percent);
        $this->assertSame(20, $this->subscriptionOf($second)->discount_percent);

        // A store outside an organization pays the full price, as ever.
        [$other] = $this->makeStore('other');
        $this->assertNull($other->organization_id);
        $this->assertSame(0, $this->subscriptionOf($other)->discount_percent);
    }

    public function test_an_extra_store_of_the_same_name_gets_another_address(): void
    {
        [$second] = $this->extraStore($this->organization(), 'Acme');
        $this->assertNotSame('acme', $second->slug);
        $this->assertStringStartsWith('acme', $second->slug);
    }

    public function test_a_password_the_owner_resets_counts_in_all_their_stores_and_nowhere_else(): void
    {
        $organization = $this->organization();
        [$second, $secondOwner] = $this->extraStore($organization, 'Second');
        [, $stranger] = $this->makeStore('other');
        $staff = $this->makeStaff();
        // The owner's email as staff of somebody else's store is another account.
        $elsewhere = ClientUser::create(['tenant_id' => $stranger->tenant_id, 'name' => 'Owner', 'email' => $this->owner->email, 'password' => 'password']);

        app()->instance('tenant', $second);
        $token = Password::broker('client_users')->createToken($secondOwner);
        $this->post($this->url('admin/reset-password', 'second'), ['token' => $token, 'email' => $this->owner->email, 'password' => 'brand-new-1', 'password_confirmation' => 'brand-new-1'])
            ->assertRedirect($this->url('admin/login', 'second'));

        foreach ([$this->owner, $secondOwner] as $mine) {
            $this->assertTrue(Hash::check('brand-new-1', $this->passwordOf($mine)));
        }
        foreach ([$stranger, $staff, $elsewhere] as $other) {
            $this->assertTrue(Hash::check('password', $this->passwordOf($other)));
        }
        $this->post($this->url('admin/login'), ['email' => $this->owner->email, 'password' => 'brand-new-1'])->assertSessionHasNoErrors();
        $this->assertAuthenticated('client');
    }

    public function test_a_password_reset_by_staff_or_without_an_organization_changes_only_that_account(): void
    {
        $reset = function (ClientUser $user): void {
            app()->instance('tenant', $this->tenant);
            $token = Password::broker('client_users')->createToken($user);
            $this->post($this->url('admin/reset-password'), ['token' => $token, 'email' => $user->email, 'password' => 'brand-new-1', 'password_confirmation' => 'brand-new-1'])->assertSessionHasNoErrors();
        };
        $staff = $this->makeStaff();
        [, $stranger] = $this->makeStore('other');
        $reset($this->owner);
        $this->assertTrue(Hash::check('brand-new-1', $this->passwordOf($this->owner)));

        [, $secondOwner] = $this->extraStore($this->organization(), 'Second');
        $reset($staff);
        $this->assertTrue(Hash::check('brand-new-1', $this->passwordOf($staff)));
        foreach ([$stranger, $secondOwner] as $other) {
            $this->assertTrue(Hash::check('password', $this->passwordOf($other)));
        }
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
