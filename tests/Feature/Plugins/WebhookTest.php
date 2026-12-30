<?php

namespace Tests\Feature\Plugins;

use App\Jobs\SendWebhook;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\WebhookDelivery;
use App\Plugins\Plugin;
use App\Plugins\StorePlugins;
use App\Plugins\Webhook\PublicAddress;
use App\Plugins\Webhook\WebhookPlugin;
use App\Services\Orders\OrderStatus;
use App\Services\Orders\OrderWriter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\StoreTestCase;

/** Custom Webhook: which events are sent, how, where to, and that /developers says the same. */
class WebhookTest extends StoreTestCase
{
    private const SETTINGS = ['url' => 'https://hooks.example.com/in?a=1', 'events' => ['order.placed', 'order.status_changed', 'customer.created']];

    /** @var list<string> where every name leads */
    private array $ips = ['93.184.215.14'];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Queue::fake();
        $this->app->bind(PublicAddress::class, fn () => new class($this->ips) extends PublicAddress {
            public function __construct(private array $ips)
            {
            }

            protected function lookUp(string $host): array
            {
                return $this->ips;
            }
        });
    }

    private function save(array $settings)
    {
        return $this->asOwner()->put($this->url('admin/plugins/webhook/settings'), $settings);
    }

    private function turnOn(array $settings = self::SETTINGS): void
    {
        app(StorePlugins::class)->turn(new WebhookPlugin, true);
        $this->save($settings)->assertSessionHasNoErrors();
        app()->forgetScopedInstances();
    }

    private function secret(): string
    {
        return Crypt::decryptString(app(StorePlugins::class)->settings(new WebhookPlugin)['secret']);
    }

    private function order(array $change = []): Order
    {
        $product = Product::firstOrFail();

        return DB::transaction(fn () => OrderWriter::write($change + [
            'customer_id' => OrderWriter::customer('sana@shopper.test', 'Sana')->id, 'currency_code' => 'PKR',
            'subtotal' => 20, 'shipping_cost' => 5, 'tax_cost' => 0, 'total' => 25,
            'shipping_address' => OrderWriter::address('Sana', '12 Mall Road', 'PK', '+92 300 1234567'),
        ], [['product_id' => $product->id, 'variant_id' => null, 'name' => $product->name, 'qty' => 2, 'price' => 10]]));
    }

    /** @return list<array> what was queued so far */
    private function queued(): array
    {
        return Queue::pushed(SendWebhook::class)->map(fn ($job) => json_decode($job->body, true))->all();
    }

    private function deliver(): WebhookDelivery
    {
        app()->forgetInstance('tenant');
        app()->call([Queue::pushed(SendWebhook::class)->last()->withFakeQueueInteractions(), 'handle']);
        app()->instance('tenant', $this->tenant);

        return WebhookDelivery::latest('id')->first();
    }

    public function test_events_are_sent_whoever_caused_them(): void
    {
        $this->turnOn();
        $order = $this->order();
        OrderStatus::change($order, 'shipped');
        $order->update(['tracking_number' => 'TCS1']);
        [$customer, $placed, $changed] = $this->queued();
        $this->assertCount(3, $this->queued());
        $this->assertSame(['customer.created', 'sana@shopper.test'], [$customer['event'], $customer['data']['customer']['email']]);
        $this->assertSame(['order.placed', $order->order_number, 'pending', 2], [$placed['event'], $placed['data']['order']['number'], $placed['data']['order']['status'], $placed['data']['order']['items'][0]['qty']]);
        $this->assertSame(['address' => '12 Mall Road', 'country_code' => 'PK'], $placed['data']['order']['shipping_address']);
        $this->assertSame(['shipped', 'pending'], [$changed['data']['order']['status'], $changed['data']['order']['previous_status']]);
        $this->assertStringNotContainsString('password', json_encode($this->queued()));
    }

    public function test_an_order_paid_online_is_placed_once_it_is_paid(): void
    {
        $this->turnOn(['events' => ['order.placed', 'order.status_changed']] + self::SETTINGS);
        $order = $this->order(['payment_method' => Order::ONLINE]);
        $given_up = $this->order(['payment_method' => Order::ONLINE]);
        OrderStatus::change($given_up, 'cancelled');
        $this->assertSame([], $this->queued());
        $order->update(['payment_status' => 'paid']);
        $this->assertSame([['order.placed', $order->order_number]], array_map(fn ($sent) => [$sent['event'], $sent['data']['order']['number']], $this->queued()));
    }

    public function test_nothing_is_sent_for_an_order_that_was_not_saved_nor_while_it_is_off(): void
    {
        $this->order();
        $this->assertSame([], $this->queued());
        $this->turnOn(['events' => ['order.placed']] + self::SETTINGS);
        rescue(fn () => DB::transaction(function () {
            $this->order();
            throw new \RuntimeException('no');
        }), report: false);
        Customer::create(['name' => 'Ali', 'email' => 'ali@shopper.test', 'password' => 'password']);
        $this->assertSame([], $this->queued());
    }

    public function test_it_is_signed_and_goes_to_the_address_that_was_checked(): void
    {
        $this->turnOn();
        $this->order();
        Http::fake(['hooks.example.com/*' => Http::response('ok', 204)]);
        $delivery = $this->deliver();
        $this->assertSame([204, 1, null], [$delivery->status_code, $delivery->attempts, $delivery->error]);
        $this->assertNotNull($delivery->delivered_at);
        Http::assertSent(fn ($request) => $request->url() === 'https://hooks.example.com/in?a=1'
            && $request->header('X-Webhook-Signature')[0] === 'sha256=' . hash_hmac('sha256', $request->body(), $this->secret())
            && $request->header('X-Webhook-Id')[0] === (string) $delivery->id && $request->header('X-Webhook-Event')[0] === 'order.placed');
        // A second worker with the same job sends nothing.
        $this->deliver();
        Http::assertSentCount(1);
        $this->asOwner()->get($this->url('admin/plugins/webhook/deliveries'))->assertOk()->assertSee('Delivered (204)')->assertSee('order.placed');
    }

    public function test_it_is_tried_five_times(): void
    {
        $this->turnOn();
        $this->order();
        Http::fake(['*' => Http::sequence()->push('', 500)->push('', 301, ['Location' => 'http://127.0.0.1/'])->pushFailedConnection()->push('', 404)->push('', 500)]);
        foreach (['answered with 500', 'redirected', 'No answer', 'answered with 404'] as $try => $error) {
            $delivery = $this->deliver();
            $this->assertStringContainsString($error, $delivery->error);
            $this->assertNull($delivery->failed_at);
            Queue::pushed(SendWebhook::class)->last()->assertReleased(SendWebhook::WAITS[$try]);
        }
        $this->assertNotNull($this->deliver()->failed_at);
        $this->asOwner()->get($this->url('admin/plugins/webhook/deliveries'))->assertSee('Failed')->assertSee('5 tries');
    }

    public function test_our_own_machines_are_never_reached(): void
    {
        foreach (['http://example.com', 'https://127.0.0.1/', 'https://localhost/x', 'https://2130706433/', 'https://example.com:8443/', 'https://me:pw@example.com/', 'https://[::1]/', 'https://example.com@10.0.0.1/', "https://example.com\n.evil/", 'ftp://example.com', ''] as $url) {
            app(StorePlugins::class)->turn(new WebhookPlugin, true);
            $this->save(['url' => $url] + self::SETTINGS)->assertSessionHasErrors('url');
        }
        $this->turnOn();
        $this->order();
        foreach ([['127.0.0.1'], ['10.1.2.3'], ['169.254.169.254'], ['100.64.0.1'], ['192.168.1.1'], ['93.184.215.14', '172.16.0.9'], []] as $this->ips) {
            $this->assertStringContainsString('not found on the internet', $this->deliver()->error);
        }
        Http::assertNothingSent();
    }

    public function test_the_secret_is_kept_until_a_new_one_is_asked_for(): void
    {
        $this->turnOn();
        $first = $this->secret();
        $this->assertSame(40, strlen($first));
        $this->get($this->url('admin/plugins/webhook/settings'))->assertSee($first)->assertSee('/developers');
        $this->save(['secret' => 'mine'] + self::SETTINGS);
        app()->forgetScopedInstances();
        $this->assertSame($first, $this->secret());
        $this->save(['secret' => 'new'] + self::SETTINGS);
        app()->forgetScopedInstances();
        $this->assertNotSame($first, $this->secret());
        $this->save(['url' => 'https://example.com', 'events' => ['moon']])->assertSessionHasErrors('events');
        $this->save(['url' => 'https://example.com'])->assertSessionHasErrors('events');
    }

    public function test_a_test_can_be_sent_and_old_deliveries_go(): void
    {
        app(StorePlugins::class)->turn(new WebhookPlugin, true);
        $test = fn () => $this->asOwner()->post($this->url('admin/plugins/webhook/deliveries/test'));
        $test()->assertSessionHas('error');
        $this->turnOn();
        $test()->assertSessionHas('success');
        $this->assertSame([['test', ['message' => 'It works.']]], array_map(fn ($sent) => [$sent['event'], $sent['data']], $this->queued()));

        app(StorePlugins::class)->turn(new WebhookPlugin, false);
        $this->assertStringContainsString('turned off', $this->deliver()->error);
        $this->get($this->url('admin/plugins/webhook/deliveries'))->assertNotFound();
        $this->travel(31)->days();
        $this->artisan('model:prune', ['--model' => [WebhookDelivery::class]])->assertSuccessful();
        $this->assertSame(0, WebhookDelivery::count());
    }

    public function test_the_page_for_developers_says_what_is_true(): void
    {
        $page = $this->get('http://localhost/developers')->assertOk()->getContent();
        foreach ((new \ReflectionClass(Plugin::class))->getMethods() as $method) {
            $this->assertStringContainsString("<code class=\"whitespace-nowrap\">{$method->name}(", $page);
        }
        foreach (['app/Plugins/Plugin.php', 'app/Plugins/PluginRegistry.php', 'resources/views/plugins', 'routes/plugins', 'tests/Feature/Plugins'] as $path) {
            $this->assertFileExists(base_path($path));
        }

        $this->turnOn();
        $this->order();
        preg_match('#id="example">(.*?)</pre>#s', $page, $example);
        $shape = function ($value) use (&$shape) {
            return is_array($value) ? array_map($shape, $value) : null;
        };
        $this->assertSame($shape(json_decode(html_entity_decode($example[1]), true, flags: JSON_THROW_ON_ERROR)), $shape(collect($this->queued())->firstWhere('event', 'order.placed')));
        $this->get('http://localhost/sitemap.xml')->assertSee('/developers');
    }
}
