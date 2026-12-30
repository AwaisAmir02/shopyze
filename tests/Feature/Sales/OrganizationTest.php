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

    private function allowMoreStores(): void
    {
        $this->tenant->plan->update(['allows_extra_stores' => true, 'price_pkr' => 2800]);
    }

    private function add(string $name, ?int $plan = null)
    {
        return $this->asOwner()->post($this->url('admin/stores'), ['store_name' => $name, 'plan_id' => $plan ?? $this->tenant->plan_id]);
    }

    private function assertMayNotAdd(string $why): void
    {
        $this->asOwner()->get($this->url('admin/products'))->assertOk()->assertDontSee('Add a Store');
        $this->get($this->url('admin/stores/create'))->assertRedirect($this->url('admin/billing'));
        $before = Tenant::count();
        $this->add('Sneaky')->assertRedirect($this->url('admin/billing'))->assertSessionHas('error', fn ($error) => str_contains($error, $why));
        $this->assertSame($before, Tenant::count());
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

    public function test_an_owner_adds_a_store_and_arrives_in_it(): void
    {
        $this->allowMoreStores();
        $small = Plan::create(['name' => 'Small', 'price' => 99, 'price_pkr' => 28000, 'billing_cycle' => 'yearly', 'max_products' => 5, 'custom_domain_allowed' => false, 'features' => []]);
        $this->asOwner()->get($this->url('admin/products'))->assertSee('href="' . $this->url('admin/stores/create') . '"', false);
        $this->get($this->url('admin/stores/create'))->assertOk()
            ->assertSee('20% off this store', false)->assertSee('$79.20 / Rs 22,400')->assertSee('per year')->assertSee('$8 / Rs 2,240');

        $response = $this->add('Second Shop', $small->id)->assertRedirectContains('http://second-shop.localhost/admin/sign-in/');

        $organization = Organization::sole();
        $this->assertSame(['Acme', 'Owner', $this->owner->email], [$organization->name, $organization->owner_name, $organization->owner_email]);
        $this->assertTrue($organization->primaryTenant->is($this->tenant));
        $second = Tenant::where('slug', 'second-shop')->sole();
        $this->assertTrue($second->organization->is($organization) && $second->plan->is($small));
        $this->assertSame([20, true], [$this->subscriptionOf($second)->discount_percent, $this->subscriptionOf($second)->is_trial]);
        $this->assertSame([0, false], [$this->subscriptionOf($this->tenant)->discount_percent, $this->subscriptionOf($this->tenant)->is_trial]);

        // Signed in there, and later with the password they have.
        auth('client')->forgetUser();
        $this->flushSession();
        $this->get($response->headers->get('Location'))->assertRedirect($this->url('admin/welcome', 'second-shop'));
        $this->assertSame($second->id, auth('client')->user()->tenant_id);
        $this->assertTrue(auth('client')->user()->isOwner());
        $this->assertTrue(Hash::check('password', $this->passwordOf($organization->owners()->where('tenant_id', $second->id)->sole())));

        // Another one joins the same organization, also from the new store, which has no such plan itself.
        app()->instance('tenant', $second);
        $this->post($this->url('admin/stores', 'second-shop'), ['store_name' => 'Third', 'plan_id' => $small->id])->assertRedirectContains('http://third.localhost/');
        $this->assertSame(['Acme', 'Second Shop', 'Third'], Organization::sole()->tenants->pluck('name')->all());
    }

    public function test_a_second_click_adds_no_second_store(): void
    {
        $this->allowMoreStores();
        $this->add('Second');
        $this->add('Second')->assertRedirectContains('http://second.localhost/admin/sign-in/');
        $this->assertSame(2, Tenant::count());
        $this->travel(3)->minutes();
        $this->add('Second');
        $this->assertSame(3, Tenant::count());
    }

    public function test_only_a_paid_plan_that_allows_it_lets_an_owner_add_a_store(): void
    {
        $this->assertMayNotAdd('does not include more stores');
        $this->allowMoreStores();
        $this->subscriptionOf($this->tenant)->update(['is_trial' => true]);
        $this->assertMayNotAdd('once your plan is paid');
        $this->subscriptionOf($this->tenant)->update(['is_trial' => false]);
        $this->asOwner()->get($this->url('admin/stores/create'))->assertOk();
        $this->assertSame(0, Organization::count());
    }

    public function test_an_organization_has_ten_stores_at_most(): void
    {
        $this->allowMoreStores();
        $organization = $this->organization();
        foreach (range(2, Organization::MAX_STORES) as $n) {
            $this->asOwner()->get($this->url('admin/stores/create'))->assertOk();
            $this->extraStore($organization, "Shop {$n}");
        }
        $this->assertMayNotAdd('10 stores');
    }

    public function test_the_form_asks_for_a_name_and_a_plan(): void
    {
        $this->allowMoreStores();
        $this->asOwner()->post($this->url('admin/stores'), [])->assertSessionHasErrors(['store_name', 'plan_id']);
        $this->add('Second', 999999)->assertSessionHasErrors('plan_id');
        $this->assertSame([1, 0], [Tenant::count(), Organization::count()]);
    }

    public function test_staff_can_not_add_stores(): void
    {
        $this->allowMoreStores();
        $this->actingAs($this->makeStaff(), 'client');
        $this->get($this->url('admin/products'))->assertOk()->assertDontSee('Add a Store');
        $this->get($this->url('admin/stores/create'))->assertForbidden();
        $this->post($this->url('admin/stores'), ['store_name' => 'Second', 'plan_id' => $this->tenant->plan_id])->assertForbidden();
        $this->assertSame(1, Tenant::count());
    }

    public function test_when_the_store_can_not_be_made_there_is_no_organization_either(): void
    {
        $this->allowMoreStores();
        $this->mock(TenantProvisioner::class)->shouldReceive('provision')->andThrow(new \App\Exceptions\CentralDomainNotConfigured('No domain'));
        $this->add('Second')->assertSessionHasErrors('store_name');
        $this->assertSame(0, Organization::count());
        $this->assertNull($this->tenant->refresh()->organization_id);
    }

    /** Presses the store's name in the switcher and follows where it leads. */
    private function open(Tenant $store, string $from = 'acme')
    {
        $location = $this->post($this->url("admin/stores/{$store->id}/open", $from))->assertRedirectContains("http://{$store->slug}.localhost/admin/sign-in/")->headers->get('Location');
        auth('client')->forgetUser(); // every store has a session of its own
        $this->flushSession();

        return $this->get($location);
    }

    public function test_an_owner_switches_between_their_stores(): void
    {
        $this->allowMoreStores();
        [$second] = $this->extraStore($this->organization(), 'Second', trialDays: 14);
        $second->forceFill(['look_chosen_at' => now()])->save();
        $this->makeStore('other');

        $this->asOwner()->get($this->url('admin/products'))->assertOk()
            ->assertSeeInOrder(['data-store-switcher', 'Acme', 'Your stores', 'aria-current="true"', 'Acme', 'Active', $this->url("admin/stores/{$second->id}/open"), 'Second', 'Free trial', $this->url('admin/stores/create'), 'Search menu'], false)
            ->assertDontSee('Other');

        $this->open($second)->assertRedirect($this->url('admin', 'second'))->assertSessionHas('success', 'You are now in Second.');
        $this->assertSame($second->id, auth('client')->user()->tenant_id);
        $this->get($this->url('admin', 'second'))->assertOk()->assertSee($this->url("admin/stores/{$this->tenant->id}/open", 'second'), false);

        $this->tenant->forceFill(['look_chosen_at' => now()])->save();
        $this->open($this->tenant, 'second')->assertRedirect($this->url('admin'));
        $this->assertSame($this->owner->id, auth('client')->id());
    }

    public function test_a_store_that_is_not_active_opens_on_its_billing_page(): void
    {
        [$second] = $this->extraStore($this->organization(), 'Second');
        $second->update(['status' => 'suspended']);
        $this->asOwner()->get($this->url('admin/products'))->assertOk()->assertSeeInOrder(['Second', 'Not active']);

        $this->open($second)->assertRedirect($this->url('admin/billing', 'second'));
        $this->get($this->url('admin/billing', 'second'))->assertOk()->assertSee('You are now in Second.')->assertDontSee('stores/create', false);
        $this->get($this->url('admin/products', 'second'))->assertRedirect($this->url('admin/billing', 'second'));

        // And back again.
        $this->open($this->tenant, 'second');
        $this->assertSame($this->owner->id, auth('client')->id());
    }

    public function test_nobody_else_can_switch(): void
    {
        [$second] = $this->extraStore($this->organization(), 'Second');
        [$stranger, $strangerOwner] = $this->makeStore('other');
        $this->asOwner()->post($this->url("admin/stores/{$stranger->id}/open"))->assertNotFound();

        $this->actingAs($this->makeStaff(), 'client')->get($this->url('admin/products'))->assertOk()->assertDontSee('data-store-switcher', false)->assertDontSee('Second');
        $this->post($this->url("admin/stores/{$second->id}/open"))->assertForbidden();

        app()->instance('tenant', $stranger);
        $this->actingAs($strangerOwner, 'client')->get($this->url('admin/products', 'other'))->assertOk()->assertDontSee('data-store-switcher', false);
        $this->post($this->url("admin/stores/{$second->id}/open", 'other'))->assertNotFound();
    }

    public function test_the_owner_sees_what_all_stores_cost_on_one_page(): void
    {
        $this->allowMoreStores();
        $yearly = Plan::create(['name' => 'Yearly', 'price' => 99, 'price_pkr' => 28000, 'billing_cycle' => 'yearly', 'max_products' => 5, 'custom_domain_allowed' => false, 'features' => []]);
        $organization = $this->organization();
        [$second] = $this->extraStore($organization, 'Second');
        $this->asOwner()->get($this->url('admin/billing'))->assertOk()
            ->assertSeeInOrder(['All your stores', 'Acme', 'First store', '$10 / Rs 2,800', 'None', 'Second', '$8 / Rs 2,240', '20%', 'All together', '$18 / Rs 5,040'])
            ->assertDontSee('Monthly plans');

        [$third] = $this->extraStore($organization, 'Third', $yearly);
        $third->update(['status' => 'suspended']);
        $this->subscriptionOf($second)->invoices()->create(['amount' => 8, 'currency' => 'USD', 'gateway' => 'manual', 'transaction_id' => 'TX-SECOND', 'status' => 'paid', 'paid_at' => now()]);
        [$other] = $this->makeStore('other');
        $this->subscriptionOf($other)->invoices()->create(['amount' => 10, 'currency' => 'USD', 'gateway' => 'manual', 'transaction_id' => 'TX-OTHER', 'status' => 'paid', 'paid_at' => now()]);
        $this->get($this->url('admin/billing'))->assertOk()
            ->assertSeeInOrder(['Third', 'Not active', '$79.20 / Rs 22,400', 'Monthly plans', '$18 / Rs 5,040', 'Yearly plans', '$79.20 / Rs 22,400', 'All together', '$97.20 / Rs 27,440', 'Billing History', 'Second', 'TX-SECOND'])
            ->assertDontSee('TX-OTHER');

        // No rupee total when one of the plans has no price in rupees.
        $yearly->update(['price_pkr' => null]);
        $this->get($this->url('admin/billing'))->assertSee('$97.20')->assertDontSee('$97.20 /')->assertDontSee('Rs 27,440');

        // In the extra store itself: its own price after the discount.
        app()->instance('tenant', $second);
        $this->actingAs($organization->owners()->where('tenant_id', $second->id)->sole(), 'client')->get($this->url('admin/billing', 'second'))->assertOk()
            ->assertSeeInOrder(['Current Plan', '$8 / Rs 2,240 per month', '20% off $10 / Rs 2,800', 'All your stores']);
    }

    public function test_staff_and_other_owners_see_only_their_own_store_on_the_billing_page(): void
    {
        [$second] = $this->extraStore($this->organization(), 'Second');
        $this->subscriptionOf($second)->invoices()->create(['amount' => 8, 'currency' => 'USD', 'gateway' => 'manual', 'transaction_id' => 'TX-SECOND', 'status' => 'paid', 'paid_at' => now()]);
        $this->actingAs($this->makeStaff(), 'client')->get($this->url('admin/billing'))->assertOk()->assertDontSee('All your stores')->assertDontSee('Second')->assertDontSee('TX-SECOND');

        [$other, $stranger] = $this->makeStore('other');
        app()->instance('tenant', $other);
        $this->actingAs($stranger, 'client')->get($this->url('admin/billing', 'other'))->assertOk()->assertSee('$10 per month')->assertDontSee('All your stores')->assertDontSee('% off');
    }

    public function test_the_super_admin_sees_the_discounted_price_and_the_organization(): void
    {
        [$second] = $this->extraStore($this->organization(), 'Second');
        $this->makeStore('other');
        app()->forgetInstance('tenant');
        $this->asAdmin()->get('http://localhost/admin/subscriptions/' . $this->subscriptionOf($second)->id . '/edit')->assertOk()
            ->assertSee('Test ($8 per month)')->assertSee('To receive for Test')->assertSee('<strong>$8</strong> per month', false)->assertSee('20% off $10');
        $this->get('http://localhost/admin/subscriptions/' . $this->subscriptionOf($this->tenant)->id . '/edit')->assertOk()
            ->assertSee('<strong>$10</strong> per month', false)->assertDontSee('% off');
        $this->get('http://localhost/admin/subscriptions')->assertOk()->assertSee('$8 per month (20% off)');

        $page = $this->get('http://localhost/admin/tenants')->assertOk()->assertSee('Organization: Acme (first store)')->getContent();
        $this->assertSame(2, substr_count($page, 'Organization: Acme'));
    }

    private function discounts(Tenant ...$stores): array
    {
        return array_map(fn (Tenant $store) => $this->subscriptionOf($store)->discount_percent, $stores);
    }

    public function test_when_the_first_store_is_deleted_the_oldest_other_one_pays_the_full_price(): void
    {
        $this->allowMoreStores();
        $organization = $this->organization();
        [$second, $owner] = $this->extraStore($organization, 'Second');
        [$third] = $this->extraStore($organization, 'Third');
        $this->asAdmin();
        app()->forgetInstance('tenant');
        $this->delete("http://localhost/admin/tenants/{$this->tenant->id}")->assertRedirect();

        $organization->refresh();
        $this->assertSame([$second->id, 'Second'], [$organization->primary_tenant_id, $organization->name]);
        $this->assertSame([0, 20], $this->discounts($second, $third));

        // One store left: no organization, no discount, an ordinary store.
        $this->delete("http://localhost/admin/tenants/{$second->id}")->assertRedirect();
        $this->assertSame(0, Organization::count());
        $this->assertNull($third->refresh()->organization_id);
        $this->assertSame([0], $this->discounts($third));
        $this->assertTrue($third->isOperational());
    }

    public function test_deleting_the_second_of_two_stores_ends_the_organization(): void
    {
        [$second] = $this->extraStore($this->organization(), 'Second');
        $second->delete();
        $this->assertSame(0, Organization::count());
        $this->assertNull($this->tenant->refresh()->organization_id);
        $this->asOwner()->get($this->url('admin/products'))->assertOk()->assertDontSee('data-store-switcher', false);
    }

    public function test_when_the_first_store_leaves_its_plan_the_oldest_other_one_takes_its_place(): void
    {
        $this->allowMoreStores();
        $small = Plan::create(['name' => 'Small', 'price' => 5, 'billing_cycle' => 'monthly', 'max_products' => 5, 'custom_domain_allowed' => false, 'features' => []]);
        $organization = $this->organization();
        [$second] = $this->extraStore($organization, 'Second', $small);
        [$third] = $this->extraStore($organization, 'Third', $small);
        $save = function (Tenant $store, Plan $plan): void {
            app()->forgetInstance('tenant');
            $subscription = $this->subscriptionOf($store);
            $this->asAdmin()->put("http://localhost/admin/subscriptions/{$subscription->id}", ['plan_id' => $plan->id, 'status' => 'active', 'ends_at' => now()->addMonth()->toDateString(), 'is_trial' => 0])->assertSessionHasNoErrors();
        };

        // Another plan that allows more stores changes nothing.
        $bigger = Plan::create(['name' => 'Bigger', 'price' => 500, 'billing_cycle' => 'monthly', 'max_products' => 5, 'custom_domain_allowed' => false, 'allows_extra_stores' => true, 'features' => []]);
        $save($this->tenant, $bigger);
        $this->assertSame($this->tenant->id, $organization->refresh()->primary_tenant_id);

        // The former first store gets the discount of today; the third keeps the one it has.
        PlatformSetting::updateOrCreate(['key' => PlatformSetting::EXTRA_STORE_DISCOUNT], ['value' => '35']);
        $save($this->tenant, $small);
        $this->assertSame($second->id, $organization->refresh()->primary_tenant_id);
        $this->assertSame([35, 0, 20], $this->discounts($this->tenant, $second, $third));

        // No store on such a plan any more: the stores stay, but there are no new ones.
        app()->instance('tenant', $this->tenant->refresh());
        $this->assertMayNotAdd('does not include more stores');

        // What the others do with their plans moves nothing, and one of them can bring the button back.
        $save($third, $bigger);
        $this->assertSame($second->id, $organization->refresh()->primary_tenant_id);
        app()->instance('tenant', $this->tenant->refresh());
        $this->asOwner()->get($this->url('admin/stores/create'))->assertOk();
    }

    public function test_a_change_of_plan_on_the_store_screen_counts_too(): void
    {
        $this->allowMoreStores();
        $small = Plan::create(['name' => 'Small', 'price' => 5, 'billing_cycle' => 'monthly', 'max_products' => 5, 'custom_domain_allowed' => false, 'features' => []]);
        $organization = $this->organization();
        [$second] = $this->extraStore($organization, 'Second');
        app()->forgetInstance('tenant');
        $this->asAdmin()->put("http://localhost/admin/tenants/{$this->tenant->id}", ['name' => 'Acme', 'plan_id' => $small->id, 'status' => 'active'])->assertSessionHasNoErrors();
        $this->assertSame($second->id, $organization->refresh()->primary_tenant_id);
        $this->assertSame([20, 0], $this->discounts($this->tenant, $second));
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
