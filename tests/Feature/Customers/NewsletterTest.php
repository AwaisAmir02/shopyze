<?php

namespace Tests\Feature\Customers;

use App\Models\Customer;
use App\Models\NewsletterSubscriber;
use Tests\Support\StoreTestCase;

class NewsletterTest extends StoreTestCase
{
    public function test_the_store_sees_exports_and_removes_its_subscribers(): void
    {
        $this->post($this->url('newsletter/subscribe'), ['email' => 'sana@shopper.test']);
        $this->post($this->url('newsletter/subscribe'), ['email' => '=cmd@shopper.test']);
        Customer::create(['name' => 'Sana', 'email' => 'sana@shopper.test', 'password' => 'password'])->forceFill(['unsubscribed_at' => now()])->save();
        [$other] = $this->makeStore('other');
        app()->instance('tenant', $other);
        $theirs = NewsletterSubscriber::create(['email' => 'theirs@shopper.test']);
        app()->instance('tenant', $this->tenant);

        $url = $this->url('admin/customers/newsletter');
        $this->asOwner()->get($url)->assertOk()->assertSee('sana@shopper.test')->assertSee('has unsubscribed')->assertDontSee('theirs@shopper.test');
        $this->get("{$url}?search=cmd")->assertSee('=cmd@shopper.test')->assertDontSee('sana@shopper.test');
        $csv = $this->get("{$url}/export")->assertOk()->streamedContent();
        $this->assertStringContainsString('sana@shopper.test,' . now()->format('Y-m-d') . ',No', $csv);
        $this->assertStringContainsString("'=cmd@shopper.test", $csv);
        $this->assertStringNotContainsString('theirs', $csv);
        $this->assertStringNotContainsString('sana', $this->get("{$url}/export?search=cmd")->streamedContent());

        $this->delete("{$url}/{$theirs->id}")->assertNotFound();
        $this->delete("{$url}/" . NewsletterSubscriber::where('email', 'sana@shopper.test')->value('id'))->assertSessionHas('success');
        $this->assertSame(1, NewsletterSubscriber::count());
    }
}
