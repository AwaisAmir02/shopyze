<?php

namespace Tests\Feature\Marketing;

use App\Models\ClientUser;
use App\Models\Domain;
use App\Models\Plan;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Services\Domains\StoreAddress;
use App\Services\Domains\TxtRecordResolver;
use Tests\Support\StoreTestCase;

/** A store gets its address from its name at signup; the owner changes it, or connects a domain, later. */
class StoreAddressTest extends StoreTestCase
{
    /** @return array{0: Tenant, 1: string} the store and where its owner was sent */
    private function signUp(string $name, string $email): array
    {
        app()->forgetInstance('tenant');
        $answer = $this->post('http://localhost/signup/' . Plan::first()->id, ['store_name' => $name, 'owner_name' => 'Nia', 'owner_email' => $email, 'owner_password' => 'secret-pass'])
            ->assertSessionHasNoErrors()->assertRedirect();

        return [ClientUser::withoutGlobalScopes()->where('email', $email)->firstOrFail()->tenant, $answer->headers->get('Location')];
    }

    private function change(string $slug, string $on = 'acme')
    {
        return $this->asOwner()->put($this->url('admin/settings/address', $on), ['slug' => $slug]);
    }

    public function test_signup_makes_an_address_from_the_name_and_signs_the_owner_in(): void
    {
        $this->get('http://localhost/signup/' . Plan::first()->id)->assertOk()->assertDontSee('name="slug"', false);
        [$store, $link] = $this->signUp('Sana’s Shop', 'one@shop.test');
        $this->assertSame('sanas-shop', $store->slug);
        $this->assertStringStartsWith('http://sanas-shop.localhost/admin/sign-in/', $link);
        $this->assertGuest('client');
        $this->get($link)->assertRedirect('http://sanas-shop.localhost/admin/welcome');
        $this->assertSame('one@shop.test', auth('client')->user()->email);
        $this->get('http://sanas-shop.localhost/admin/welcome')->assertOk()->assertSee('Your store is ready')->assertSee('sanas-shop.localhost');

        // Once.
        auth('client')->logout();
        $this->get($link)->assertRedirect('http://sanas-shop.localhost/admin/login');
        $this->assertGuest('client');

        $this->assertSame('sanas-shop-2', $this->signUp('Sanas Shop', 'two@shop.test')[0]->slug);
        $this->assertSame('sanas-shop-3', $this->signUp('sanas SHOP', 'three@shop.test')[0]->slug);
        $this->assertSame('store', $this->signUp('★★', 'four@shop.test')[0]->slug);
        $this->assertSame('admin-2', $this->signUp('Admin', 'five@shop.test')[0]->slug);
        $this->assertSame(45, strlen($this->signUp(str_repeat('a', 200), 'six@shop.test')[0]->slug));
    }

    public function test_the_link_is_for_that_store_and_two_minutes_only(): void
    {
        [, $link] = $this->signUp('First', 'one@shop.test');
        $this->get(str_replace('first.', 'acme.', $link))->assertRedirect($this->url('admin/login'));
        $this->assertGuest('client');
        [, $link] = $this->signUp('Second', 'two@shop.test');
        $this->travel(3)->minutes();
        $this->get($link)->assertRedirect('http://second.localhost/admin/login');
        $this->assertGuest('client');
    }

    public function test_the_owner_changes_the_address_and_the_old_one_leads_on(): void
    {
        $link = $this->change('Acme-Shoes')->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith($this->url('admin/sign-in/', 'acme-shoes'), $link);
        $this->assertSame('acme-shoes', $this->tenant->fresh()->slug);
        auth('client')->logout();
        $this->get($link)->assertRedirect($this->url('admin/settings/domains', 'acme-shoes'));
        $this->assertAuthenticatedAs($this->owner, 'client');
        $this->get($this->url('admin/settings/domains', 'acme-shoes'))->assertOk()->assertSee('Your store address is now acme-shoes.localhost')->assertSee('Old addresses that lead here');

        $old = $this->shop('category/shoes-sneakers?sort=price&page=1')->assertStatus(301)->assertRedirect($this->url('category/shoes-sneakers?sort=price&page=1', 'acme-shoes'));
        $this->assertStringContainsString('no-cache', $old->headers->get('Cache-Control'));
        $this->get($this->url('/', 'acme-shoes'))->assertOk()->assertSee('<link rel="canonical" href="http://acme-shoes.localhost', false);
        // Only pages: a payment webhook set to the old address still arrives.
        $this->assertNotSame(301, $this->post($this->url('cart/add'), [])->getStatusCode());

        // Nobody else gets it, and the store can go back.
        $this->assertSame('acme-2', StoreAddress::suggest('Acme'));
        app()->forgetInstance('tenant');
        $this->change('acme', 'acme-shoes')->assertSessionHasNoErrors();
        $this->shop('/')->assertOk();
        $this->get($this->url('/', 'acme-shoes'))->assertRedirect(rtrim($this->url('/'), '/') . '/');
    }

    public function test_what_an_address_can_be(): void
    {
        $this->makeStore('rival');
        app()->instance('tenant', $this->tenant);
        foreach (['', 'ab', '-abc', 'abc-', 'a--b', 'a.b.c', 'a_b', 'ünü', str_repeat('a', 51), 'www', 'admin', 'rival', "abc\nd"] as $bad) {
            $this->change($bad)->assertSessionHasErrors('slug');
        }
        $this->assertSame('acme', $this->tenant->fresh()->slug);
        $this->actingAs($this->makeStaff(), 'client')->put($this->url('admin/settings/address'), ['slug' => 'mine'])->assertForbidden();

        $on = 'acme';
        foreach (['acme-two', 'acme-three', 'acme-four'] as $slug) {
            $this->change($slug, $on)->assertSessionHasNoErrors();
            $on = $slug;
        }
        $this->change('acme-five', $on)->assertSessionHasErrors('slug');
        $this->change('acme-two', $on)->assertSessionHasNoErrors();
        $this->assertSame('acme-two', $this->tenant->fresh()->slug);
        $this->assertSame(1, Domain::where('tenant_id', $this->tenant->id)->where('is_primary', true)->count());
    }

    public function test_the_owner_connects_and_removes_a_domain(): void
    {
        $connect = fn (string $host) => $this->asOwner()->post($this->url('admin/settings/domains'), ['custom_domain' => $host]);
        $connect('https://My-Acme.com/x')->assertSessionHas('success');
        $domain = Domain::where('domain', 'my-acme.com')->firstOrFail();
        $this->assertFalse($domain->isVerified());
        $this->get('http://my-acme.com/')->assertNotFound();
        $this->get($this->url('admin/settings/domains'))->assertSee($domain->verification_token);
        $connect('my-acme.com')->assertSessionHasErrors('custom_domain');
        $connect('shop.localhost')->assertSessionHasErrors('custom_domain');

        $this->app->instance(TxtRecordResolver::class, new class($domain->verification_token) implements TxtRecordResolver {
            public function __construct(private string $token)
            {
            }

            public function lookup(string $name): array
            {
                return [$this->token];
            }
        });
        $this->post($this->url("admin/settings/domains/{$domain->id}/verify"))->assertSessionHas('success');
        $this->assertSame('Set up my-acme.com', SupportTicket::sole()->subject);
        $this->get('http://my-acme.com/')->assertOk();
        // Its owner changes the address there, and stays there.
        $this->asOwner()->put('http://my-acme.com/admin/settings/address', ['slug' => 'acme-new'])->assertRedirect('http://my-acme.com/admin/settings/domains');
        $this->asOwner()->delete("http://my-acme.com/admin/settings/domains/{$domain->id}")->assertSessionHas('error');
        app()->forgetInstance(Domain::class);
        $this->asOwner()->delete($this->url("admin/settings/domains/{$domain->id}", 'acme-new'))->assertSessionHas('success');
        $this->assertNull($domain->fresh());
    }

    public function test_domains_of_others_stay_theirs_unless_they_never_proved_it(): void
    {
        [$rival] = $this->makeStore('rival');
        app()->instance('tenant', $this->tenant);
        $theirs = Domain::create(['tenant_id' => $rival->id, 'domain' => 'nice.com', 'type' => 'custom', 'verification_token' => 'x']);
        $connect = fn () => $this->asOwner()->post($this->url('admin/settings/domains'), ['custom_domain' => 'nice.com']);
        $connect()->assertSessionHasErrors('custom_domain');
        $this->delete($this->url("admin/settings/domains/{$theirs->id}"))->assertNotFound();
        $theirs->forceFill(['created_at' => now()->subDays(8), 'verified_at' => now()])->save();
        $connect()->assertSessionHasErrors('custom_domain');
        $theirs->forceFill(['verified_at' => null])->save();
        $connect()->assertSessionHasNoErrors();
        $this->assertSame($this->tenant->id, Domain::where('domain', 'nice.com')->sole()->tenant_id);

        $this->tenant->plan->update(['custom_domain_allowed' => false]);
        $this->asOwner()->post($this->url('admin/settings/domains'), ['custom_domain' => 'other.com'])->assertSessionHasErrors('custom_domain');
    }
}
