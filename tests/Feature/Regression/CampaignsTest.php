<?php

namespace Tests\Feature\Regression;

use App\Jobs\SendCampaign;
use App\Mail\Marketing\CampaignEmail;
use App\Models\Customer;
use App\Models\CustomerSegment;
use App\Models\MarketingCampaign;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Support\StoreTestCase;

class CampaignsTest extends StoreTestCase
{
    private function customer(string $name, array $change = []): Customer
    {
        $customer = Customer::create(['name' => $name, 'email' => strtolower($name) . '@shopper.test', 'password' => 'password']);
        $customer->forceFill($change)->save();

        return $customer;
    }

    private function write(array $change = []): MarketingCampaign
    {
        $this->asOwner()->post($this->url('admin/campaigns'), $change + [
            'subject' => 'Eid sale, {name}', 'body' => '<div>Dear {name}, <strong>20% off</strong> <a href="/category/shoes">here</a><script>alert(1)</script></div>',
        ])->assertSessionHasNoErrors();

        return MarketingCampaign::latest('id')->firstOrFail();
    }

    private function send(MarketingCampaign $campaign)
    {
        return $this->asOwner()->post($this->url("admin/campaigns/{$campaign->id}/send"));
    }

    public function test_it_is_written_previewed_and_sent_to_everybody_who_wants_it(): void
    {
        $sana = $this->customer('Sana<b>');
        $this->customer('Gone', ['unsubscribed_at' => now()]);
        $campaign = $this->write();
        $this->assertStringNotContainsString('script', $campaign->body);
        $this->get($this->url("admin/campaigns/{$campaign->id}"))->assertSee('Send to 1 customer')->assertSee('20% off');
        $this->get($this->url('admin/campaigns'))->assertSee('Draft');

        $this->post($this->url("admin/campaigns/{$campaign->id}/test"))->assertSessionHas('success');
        Mail::assertQueued(CampaignEmail::class, fn ($mail) => $mail->hasTo($this->owner->email) && $mail->customer === null);
        $this->assertFalse($campaign->fresh()->isSent());

        $this->send($campaign)->assertSessionHas('success');
        $mails = Mail::queued(CampaignEmail::class, fn ($mail) => $mail->customer !== null);
        $this->assertCount(1, $mails);
        $mail = $mails->first();
        $this->assertSame('Eid sale, Sana<b>', $mail->envelope()->subject);
        $mail->assertSeeInHtml('Dear Sana&lt;b&gt;,', false)->assertSeeInHtml('href="' . $this->url('category/shoes') . '"', false)->assertSeeInHtml('Unsubscribe')->assertDontSeeInHtml('GetShopyze');
        $this->assertStringStartsWith('<' . $this->url("unsubscribe/{$sana->id}?signature="), $mail->headers()->text['List-Unsubscribe']);

        $campaign->refresh();
        $this->assertSame([1, 'All customers', true], [$campaign->sent_count, $campaign->audience, $campaign->finished_at !== null]);
        $this->get($this->url('admin/campaigns'))->assertSee('Sent to 1 customer');
        // Once sent it stays as it is.
        $this->send($campaign)->assertSessionHas('error');
        $this->put($this->url("admin/campaigns/{$campaign->id}"), ['subject' => 'x', 'body' => 'y'])->assertSessionHas('error');
        $this->delete($this->url("admin/campaigns/{$campaign->id}"))->assertSessionHas('error');
        $this->assertSame('Eid sale, {name}', $campaign->fresh()->subject);
    }

    public function test_a_segment_gets_it_and_a_deleted_one_never_means_everybody(): void
    {
        $this->customer('Vip')->update(['tags' => 'VIP']);
        $this->customer('Other');
        $segment = CustomerSegment::create(['name' => 'Best', 'filters' => ['tag' => 'VIP']]);
        $campaign = $this->write(['customer_segment_id' => $segment->id]);
        $lost = $this->write(['customer_segment_id' => $segment->id]);

        Queue::fake();
        $this->send($campaign)->assertSessionHas('success');
        Queue::assertPushed(SendCampaign::class, 1);
        // Deleted after sending began: it still goes to those it was for.
        $segment->delete();
        (new SendCampaign($campaign->id, $this->tenant->id))->handle();
        $this->assertSame([1, 'Best'], [$campaign->fresh()->sent_count, $campaign->fresh()->audience]);
        Mail::assertQueued(CampaignEmail::class, fn ($mail) => $mail->hasTo('vip@shopper.test'));

        $this->get($this->url("admin/campaigns/{$lost->id}"))->assertSee('A deleted segment')->assertDontSee('Send to');
        $this->send($lost)->assertSessionHas('error');
        $this->assertFalse($lost->fresh()->isSent());
        $this->put($this->url("admin/campaigns/{$lost->id}"), ['subject' => 'x', 'body' => 'y', 'customer_segment_id' => 0])->assertSessionHasErrors('customer_segment_id');
    }

    public function test_many_customers_are_done_in_parts_and_nobody_twice(): void
    {
        $rows = [];
        for ($i = 1; $i <= 230; $i++) {
            $rows[] = ['tenant_id' => $this->tenant->id, 'name' => "C{$i}", 'email' => "c{$i}@shopper.test", 'password' => 'x'];
        }
        Customer::insert($rows);
        $campaign = $this->write();
        $this->send($campaign);
        $this->assertSame(230, $campaign->fresh()->sent_count);
        $this->assertCount(230, Mail::queued(CampaignEmail::class)->map(fn ($mail) => $mail->to[0]['address'])->unique());
        // The job runs once more: nothing happens, and it works without the store of a request.
        app()->forgetInstance('tenant');
        (new SendCampaign($campaign->id, $this->tenant->id))->handle();
        $this->assertFalse(app()->bound('tenant'));
        Mail::assertQueuedCount(231); // with the welcome email of the store
    }

    public function test_unsubscribing_needs_the_link_from_the_email(): void
    {
        $sana = $this->customer('Sana');
        $campaign = $this->write();
        $mail = new CampaignEmail($campaign, $this->tenant, $sana);
        $link = trim($mail->headers()->text['List-Unsubscribe'], '<>');

        auth('client')->forgetUser();
        $this->get($this->url("unsubscribe/{$sana->id}"))->assertForbidden();
        $this->post(str_replace("/{$sana->id}?", '/' . ($sana->id + 1) . '?', $link))->assertForbidden();
        $this->get($link)->assertOk()->assertSee('Unsubscribe?');
        $this->assertNull($sana->fresh()->unsubscribed_at);
        $this->post($link, ['List-Unsubscribe' => 'One-Click'])->assertOk()->assertSee('You are unsubscribed');
        $this->assertNotNull($sana->fresh()->unsubscribed_at);
        $this->send($campaign)->assertSessionHas('error');
        $this->asOwner()->get($this->url("admin/customers/{$sana->id}"))->assertSee('unsubscribed from campaigns');
        // One that was already waiting in the queue isn't delivered.
        $this->assertNull((new CampaignEmail($campaign, $this->tenant, $sana->fresh()))->send(app('mail.manager')));
    }

    public function test_limits_and_other_stores(): void
    {
        $this->customer('Sana');
        for ($i = 0; $i < MarketingCampaign::MAX_PER_DAY; $i++) {
            $this->send($this->write())->assertSessionHas('success');
        }
        $campaign = $this->write();
        $this->send($campaign)->assertSessionHas('error');
        $this->travel(25)->hours();
        $this->send($campaign)->assertSessionHas('success');

        $this->asOwner()->post($this->url('admin/campaigns'), ['subject' => 'x', 'body' => '<div><br></div>'])->assertSessionHasErrors('body');
        [$other, $owner] = $this->makeStore('other');
        app()->instance('tenant', $other);
        $this->actingAs($owner, 'client')->get($this->url("admin/campaigns/{$campaign->id}", 'other'))->assertNotFound();
    }
}
