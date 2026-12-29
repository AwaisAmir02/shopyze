<?php

namespace Tests\Feature\Regression;

use App\Mail\Staff\StaffInvitation;
use App\Models\ClientUser;
use Illuminate\Support\Facades\Mail;
use Tests\Support\StoreTestCase;

class StaffTest extends StoreTestCase
{
    /** @return array{0: ClientUser, 1: string} */
    private function invite(string $email = 'Sara@Example.test'): array
    {
        Mail::fake();
        $this->asOwner()->post($this->url('admin/staff'), ['name' => 'Sara', 'email' => $email, 'areas' => ['products', 'orders']])->assertSessionHasNoErrors()->assertRedirect($this->url('admin/staff'));
        $user = ClientUser::where('email', strtolower($email))->firstOrFail();
        $url = null;
        Mail::assertQueued(StaffInvitation::class, function ($mail) use (&$url) {
            $url = $mail->url;
            $mail->assertSeeInHtml('Acme')->assertDontSeeInHtml('GetShopyze');

            return $mail->hasTo('sara@example.test');
        });

        return [$user, $url];
    }

    private function signOut(): void
    {
        auth('client')->logout();
        $this->flushSession();
    }

    public function test_an_invited_person_chooses_a_password_and_becomes_staff(): void
    {
        [$sara, $url] = $this->invite();
        $this->assertStringStartsWith($this->url('admin/invitation/'), $url);
        $this->get($this->url('admin/staff'))->assertOk()->assertSee('Invited, not joined yet')->assertSee($url);
        $this->signOut();

        $this->get($url)->assertOk()->assertSee('sara@example.test');
        $this->post($url, ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->assertGuest('client');
        $this->post($url, ['password' => 'long-enough', 'password_confirmation' => 'long-enough'])->assertRedirect($this->url('admin'));
        $this->assertAuthenticatedAs($sara->fresh(), 'client');
        $this->assertNull($sara->fresh()->invited_at);

        $this->get($this->url('admin/products'))->assertOk()->assertDontSee('href="' . $this->url('admin/staff') . '"', false);
        $this->get($this->url('admin/staff'))->assertForbidden();
        $this->post($this->url('admin/staff'), ['name' => 'X', 'email' => 'x@x.test'])->assertForbidden();

        // The link worked once.
        $this->signOut();
        $this->get($url)->assertOk()->assertSee('no longer works');
        $this->post($url, ['password' => 'another-one', 'password_confirmation' => 'another-one'])->assertOk()->assertSee('no longer works');
        $this->assertGuest('client');
        $this->post($this->url('admin/login'), ['email' => 'sara@example.test', 'password' => 'long-enough'])->assertRedirect();
        $this->assertAuthenticated('client');
    }

    public function test_changed_old_and_replaced_links_do_not_work(): void
    {
        [$sara, $url] = $this->invite();
        $owner = ClientUser::where('id', '!=', $sara->id)->firstOrFail();
        $this->post($this->url("admin/staff/{$sara->id}/resend"))->assertSessionHas('success');
        $new = $sara->fresh()->invitationUrl();
        $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        $this->signOut();

        foreach ([$url, str_replace("invitation/{$sara->id}", "invitation/{$owner->id}", $new), $new . 'x', $this->url("admin/invitation/{$sara->id}"),
            str_replace('acme.localhost', 'other.localhost', $new)] as $bad) {
            $this->get($bad)->assertOk()->assertSee('no longer works');
        }
        $this->app->instance('tenant', $this->tenant);
        $this->get($new)->assertOk()->assertSee('choose a password');
        $this->travel(9)->days();
        $this->get($new)->assertOk()->assertSee('no longer works');
    }

    public function test_only_staff_of_this_store_can_be_removed(): void
    {
        $staff = $this->makeStaff();
        $owner = ClientUser::where('id', '!=', $staff->id)->firstOrFail();
        [, $foreign] = $this->makeStore('other');
        app()->instance('tenant', $this->tenant);

        $this->asOwner()->delete($this->url("admin/staff/{$owner->id}"))->assertForbidden();
        $this->delete($this->url("admin/staff/{$foreign->id}"))->assertNotFound();
        $this->post($this->url("admin/staff/{$staff->id}/resend"))->assertNotFound();
        $this->delete($this->url("admin/staff/{$staff->id}"))->assertSessionHas('success');
        $this->assertNull(ClientUser::find($staff->id));

        $this->post($this->url('admin/staff'), ['name' => 'Again', 'email' => strtoupper($owner->email)])->assertSessionHasErrors('email');
        // The other store's people are free to work here too.
        Mail::fake();
        $this->post($this->url('admin/staff'), ['name' => 'Both', 'email' => $foreign->email, 'areas' => ['posts']])->assertSessionHasNoErrors();
    }
}
