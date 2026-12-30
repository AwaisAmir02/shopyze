<?php

namespace Tests\Feature\Marketing;

use App\Models\Admin;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\Tenant;
use Tests\Support\StoreTestCase;

/** Signup starts a free trial; the super admin sets its length and switches stores to a paid plan. */
class TrialTest extends StoreTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->forgetInstance('tenant'); // these start on the central site
    }

    private function admin(): Admin
    {
        return Admin::firstOrCreate(['email' => 'super@test.test'], ['name' => 'Super', 'password' => 'password']);
    }

    private function signUp(string $slug = 'newshop'): Tenant
    {
        $this->post('http://localhost/signup/' . Plan::first()->id, [
            'store_name' => ucfirst($slug), 'owner_name' => 'Nia', 'owner_email' => "nia@{$slug}.test", 'owner_password' => 'secret-pass',
        ])->assertSessionHasNoErrors()->assertRedirectContains("http://{$slug}.localhost/admin/sign-in/");

        return Tenant::where('slug', $slug)->firstOrFail();
    }

    private function subscription(Tenant $tenant): Subscription
    {
        return Subscription::withoutGlobalScopes()->where('tenant_id', $tenant->id)->sole();
    }

    private function saveTrial(mixed $days)
    {
        return $this->actingAs($this->admin(), 'admin')->put('http://localhost/admin/plans/trial', ['trial_days' => $days]);
    }

    public function test_signup_needs_no_card_and_starts_a_trial(): void
    {
        $this->freezeSecond();
        $this->get('http://localhost/signup/' . Plan::first()->id)->assertOk()->assertSee('Free for 14 days')->assertDontSee('card_number')->assertDontSee('Simulat');

        $tenant = $this->signUp();
        $subscription = $this->subscription($tenant);
        $this->assertTrue($subscription->is_trial);
        $this->assertTrue($subscription->ends_at->equalTo(now()->addDays(14)));
        $this->assertTrue($tenant->isOperational());
        $this->assertSame(0, SubscriptionInvoice::count());
    }

    public function test_the_super_admin_sets_the_trial_length_for_new_stores_only(): void
    {
        $this->freezeSecond();
        $before = $this->signUp('before');
        $this->saveTrial(30)->assertRedirect('http://localhost/admin/plans')->assertSessionHas('success');
        $after = $this->signUp('after');

        $this->assertTrue($this->subscription($before)->ends_at->equalTo(now()->addDays(14)));
        $this->assertTrue($this->subscription($after)->ends_at->equalTo(now()->addDays(30)));
        $this->get('http://localhost/')->assertSee('30-day')->assertDontSee('14-day');
        $this->get('http://localhost/admin/plans')->assertOk()->assertSee('value="30"', false);

        foreach ([0, -3, 1.5, 'abc', 366, ''] as $bad) {
            $this->saveTrial($bad)->assertSessionHasErrors('trial_days');
        }
        $this->assertSame(30, PlatformSetting::trialDays());
    }

    public function test_only_the_super_admin_can_change_the_trial(): void
    {
        $this->put('http://localhost/admin/plans/trial', ['trial_days' => 90])->assertRedirect('http://localhost/admin/login');
        $this->assertSame(14, PlatformSetting::trialDays());
    }

    public function test_when_the_trial_ends_the_store_pauses_until_the_super_admin_activates_it(): void
    {
        $tenant = $this->signUp();
        $owner = $tenant->clientUsers()->first();
        $billing = $this->url('/admin/billing', 'newshop');
        $this->actingAs($owner, 'client')->get($billing)->assertOk()->assertSee('Free trial')->assertSee('Trial ends on')->assertSee('http://localhost/about#contact')->assertDontSee('Simulate');

        $this->travel(15)->days();
        $products = $tenant->products()->withoutGlobalScopes()->count();
        $this->get($this->url('/', 'newshop'))->assertStatus(503);
        $this->actingAs($owner, 'client')->get($this->url('/admin/products', 'newshop'))->assertRedirect($billing);
        $this->get($billing)->assertOk()->assertSee('Free trial ended')->assertSee('Contact us to start your plan');
        // There used to be a button here that renewed for free.
        $this->post($this->url('/admin/billing/pay', 'newshop'))->assertNotFound();
        $this->artisan('subscriptions:expire');
        $this->assertSame($products, $tenant->products()->withoutGlobalScopes()->count());

        $subscription = $this->subscription($tenant);
        app()->forgetInstance('tenant');
        $this->actingAs($this->admin(), 'admin')->get("http://localhost/admin/subscriptions/{$subscription->id}/edit")->assertOk()->assertSee('Free trial');
        $this->put("http://localhost/admin/subscriptions/{$subscription->id}", [
            'plan_id' => $subscription->plan_id, 'status' => 'active', 'ends_at' => now()->addMonth()->toDateString(), 'is_trial' => 0,
        ])->assertRedirect('http://localhost/admin/subscriptions');

        $this->assertFalse($this->subscription($tenant)->is_trial);
        $this->get($this->url('/', 'newshop'))->assertOk();
    }

    public function test_stores_the_super_admin_creates_are_not_trials(): void
    {
        $this->assertFalse($this->subscription($this->tenant)->is_trial);
    }

    public function test_plans_show_both_prices_or_only_dollars_until_the_rupee_price_is_set(): void
    {
        $plan = Plan::first();
        $this->get('http://localhost/pricing')->assertSee('$10')->assertDontSee('Rs ');

        $data = ['name' => 'Test', 'price' => 10, 'price_pkr' => 2800, 'billing_cycle' => 'yearly', 'max_products' => 100, 'custom_domain_allowed' => 1, 'allows_extra_stores' => 0];
        $this->actingAs($this->admin(), 'admin')->put("http://localhost/admin/plans/{$plan->id}", $data)->assertSessionHasNoErrors();
        foreach (['/', '/pricing', "/signup/{$plan->id}", '/admin/plans', '/admin/subscriptions'] as $path) {
            $this->get('http://localhost' . $path)->assertOk()->assertSee('$10')->assertSee('Rs 2,800')->assertSee('year');
        }

        $this->put("http://localhost/admin/plans/{$plan->id}", ['price_pkr' => ''] + $data)->assertSessionHasNoErrors();
        $this->assertNull($plan->fresh()->price_pkr);
        $this->put("http://localhost/admin/plans/{$plan->id}", ['price_pkr' => -1] + $data)->assertSessionHasErrors('price_pkr');
    }

    public function test_the_homepage_has_its_sections_and_every_screenshot_exists(): void
    {
        $html = $this->get('http://localhost/')->assertOk()->getContent();
        $order = ['ready in minutes', 'Three steps', '11 themes', 'See all 11 themes', 'drag and drop</h2>', 'Pick a plan', 'Questions people', 'Open your store'];
        $at = array_map(fn ($text) => strpos($html, $text), $order);
        $this->assertNotContains(false, $at);
        $sorted = $at;
        sort($sorted);
        $this->assertSame($sorted, $at);

        preg_match_all('#/images/marketing/[\w-]+\.webp#', $html, $images);
        $this->assertCount(21, array_unique($images[0])); // two sizes each, the phone one
        foreach ($images[0] as $image) {
            $this->assertFileExists(public_path($image));
        }
    }
}
