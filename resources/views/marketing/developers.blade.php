@extends('marketing.layout')

@section('title', 'For Developers: Webhooks and Plugins | GetShopyze')
@section('description', 'Receive the orders and customers of a GetShopyze store in your own software with webhooks, and how a plugin for GetShopyze is built.')

@php
    $pre = 'my-4 overflow-x-auto rounded-xl bg-ink p-4 font-mono text-[0.8125rem] leading-relaxed text-white';
    $table = 'my-4 w-full text-left text-sm [&_td]:border-t [&_td]:border-line [&_td]:py-2 [&_td]:pr-4 [&_td]:align-top [&_th]:py-2 [&_th]:pr-4 [&_th]:text-ink [&_code]:text-ink';
    $hooks = [
        'key()' => 'Required. Used in addresses and in the database, so it can never change. Small letters, digits and hyphens.',
        'name()' => 'Required. Shown on the Plugins screen.',
        'description()' => 'Required. One or two sentences for the Plugins screen.',
        'isPaid()' => 'Whether a store has to buy it. The price is set by GetShopyze, not in the code.',
        'settingsView()' => 'The view with the fields of the settings screen. It receives $settings.',
        'defaults()' => 'Every setting with its value before the owner saves any. Only these are ever saved.',
        'rules()' => 'Validation rules for the settings.',
        'messages()' => 'Messages for those rules.',
        'prepare($input)' => 'Tidies what the owner typed, before it is validated.',
        'screens()' => 'Dashboard screens of its own, route name => label.',
        'blocks()' => 'Blocks it adds to the page builder. See below.',
        'headView()' => 'A view added to the <head> of every page of the storefront. It receives $plugin and $settings.',
        'seo($seo, $subject)' => 'Changes the title, description and other search data of the page being shown.',
        'hidesFromSearch($subject)' => 'Whether to leave a page out of the sitemap.',
        'notFound($request)' => 'Answers for an address that has no page, instead of the 404 page.',
        'shopEvent($event)' => 'A shopper added something to the cart, or finished the checkout. See below.',
        'storeEvent($event)' => 'An order was placed or changed status, or a customer was added. See below.',
    ];
@endphp

@section('content')
<section class="bg-white px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
    <div class="legal mx-auto max-w-3xl">
        <h1 class="text-4xl font-extrabold text-ink sm:text-5xl">For developers</h1>
        <p class="mt-4 text-lg">There are two ways to build on a store. <a href="#webhooks">Webhooks</a> send its orders and customers to your own software, and need nothing from us. <a href="#plugins">Plugins</a> add something to GetShopyze itself.</p>

        <h2 id="webhooks">Webhooks</h2>
        <p>The store's owner turns on the plugin <strong>Custom Webhook</strong> in the dashboard under Plugins, gives an address that starts with <code>https://</code> and chooses the events. It is free. We send each event to that address as a <code>POST</code> request with JSON.</p>
        <div class="overflow-x-auto"><table class="{{ $table }}">
            <thead><tr><th scope="col">Event</th><th scope="col">When</th><th scope="col">In <code>data</code></th></tr></thead>
            <tbody>
                <tr><td><code>order.placed</code></td><td>There is a new order: from the checkout, a draft, the counter or an appointment. An order that is paid online counts once it is paid.</td><td><code>order</code></td></tr>
                <tr><td><code>order.status_changed</code></td><td>The order became pending, processing, shipped, completed or cancelled.</td><td><code>order</code> with <code>previous_status</code></td></tr>
                <tr><td><code>customer.created</code></td><td>Someone registered, or ordered for the first time.</td><td><code>customer</code></td></tr>
                <tr><td><code>test</code></td><td>The owner pressed “Send a test”.</td><td><code>message</code></td></tr>
            </tbody>
        </table></div>
@verbatim
        <pre class="my-4 overflow-x-auto rounded-xl bg-ink p-4 font-mono text-[0.8125rem] leading-relaxed text-white" tabindex="0" id="example">{
  "id": 1042,
  "event": "order.placed",
  "created_at": "2027-01-05T09:30:00+00:00",
  "store": { "name": "Willow &amp; Co", "url": "https://willow.example/" },
  "data": {
    "order": {
      "number": "ORD-8K2M4QZT",
      "status": "pending",
      "payment_status": "pending",
      "payment_method": null,
      "source": "online",
      "created_at": "2027-01-05T09:30:00+00:00",
      "currency": "PKR",
      "subtotal": 7200, "discount": 0, "shipping": 250, "tax": 0, "total": 7450,
      "paid_with_gift_card": 0,
      "shipping_method": "Standard",
      "shipping_address": { "address": "12 Mall Road, Lahore", "country_code": "PK" },
      "phone": "+92 300 1234567",
      "tracking_number": null,
      "customer": { "id": 88, "name": "Sana Malik", "email": "sana@example.com", "phone": null, "created_at": "2027-01-05T09:30:00+00:00" },
      "items": [
        { "product_id": 12, "variant_id": null, "sku": "WLW-002", "name": "Canvas Day Backpack", "qty": 1, "price": 7200 }
      ]
    }
  }
}</pre>
@endverbatim
        <h2 id="signature">Check that it comes from the store</h2>
        <p>Every request has these headers: <code>X-Webhook-Event</code>, <code>X-Webhook-Id</code>, and <code>X-Webhook-Signature</code>, which is <code>sha256=</code> and the HMAC-SHA256 of the body with the secret from the plugin's settings. Compare it with your own before you use anything in the request:</p>
        <pre class="{{ $pre }}" tabindex="0">$body = file_get_contents('php://input');
$expected = 'sha256=' . hash_hmac('sha256', $body, $secret);

if (! hash_equals($expected, $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '')) {
    http_response_code(401);
    exit;
}</pre>
        <h2 id="answer">Answer it</h2>
        <ul>
            <li>Answer with a status from 200 to 299 within 8 seconds. Do slow work afterwards.</li>
            <li>With any other answer, or none, we try again after 1 minute, 10 minutes, 1 hour and 6 hours, and then give up. The owner sees this under Deliveries.</li>
            <li>The same event can arrive twice, and events can arrive in another order than they happened. The <code>id</code> stays the same when we try again: leave out one you have had.</li>
            <li>We don't follow redirects, and only send to servers that are open to the internet, on port 443 and with an IPv4 address.</li>
        </ul>

        <h2 id="plugins">Plugins</h2>
        <p>A plugin is an optional feature that a store's owner turns on or off, such as SEO Tools. Plugins are part of the code of GetShopyze: they can't be uploaded to a store, and there is no app store that you can publish to. Each one is reviewed and released by us. If you want to build one, <a href="{{ route('marketing.about') }}#contact">write to us</a> first. This is how they are made.</p>

        <h2 id="structure">Where the files go</h2>
        <pre class="{{ $pre }}" tabindex="0">app/Plugins/
  Plugin.php                      the class that every plugin extends
  PluginRegistry.php              the list of all plugins: add yours here
  GiftNotes/GiftNotesPlugin.php   your plugin, and any classes of its own
resources/views/plugins/gift-notes/
  settings.blade.php              the fields of the settings screen
  head.blade.php                  what it adds to the storefront, if anything
  note.blade.php                  the view of a block, if it has one
routes/plugins/gift-notes.php     its own dashboard screens, if any
tests/Feature/Plugins/            its tests</pre>
        <p>The folder of the views and the routes file are named after the plugin's key. The routes are listed in <code>routes/client.php</code> behind the middleware <code>plugin:gift-notes</code>, so they are there only while the plugin is on.</p>

        <h2 id="interface">The Plugin class</h2>
        <p>Extend <code>App\Plugins\Plugin</code>. Only the first three methods are required; the rest do nothing until you write them.</p>
        <div class="overflow-x-auto"><table class="{{ $table }}">
            <thead><tr><th scope="col">Method</th><th scope="col">What it is for</th></tr></thead>
            <tbody>
                @foreach ($hooks as $method => $purpose)
                    <tr><td><code class="whitespace-nowrap">{{ $method }}</code></td><td>{{ $purpose }}</td></tr>
                @endforeach
            </tbody>
        </table></div>
@verbatim
        <pre class="my-4 overflow-x-auto rounded-xl bg-ink p-4 font-mono text-[0.8125rem] leading-relaxed text-white" tabindex="0">namespace App\Plugins\GiftNotes;

use App\Plugins\Plugin;
use App\Plugins\StoreEvent;
use App\Plugins\StorePlugins;

class GiftNotesPlugin extends Plugin
{
    public function key(): string { return 'gift-notes'; }

    public function name(): string { return 'Gift Notes'; }

    public function description(): string { return 'Sends a thank-you note with each order.'; }

    public function settingsView(): ?string { return 'plugins.gift-notes.settings'; }

    public function defaults(): array { return ['note' => 'Thank you!']; }

    public function rules(): array { return ['note' => 'required|string|max:200']; }

    public function storeEvent(StoreEvent $event): void
    {
        if ($event->name === StoreEvent::ORDER_PLACED) {
            $note = app(StorePlugins::class)->settings($this, $event->store)['note'];
            // Put the slow part in a queued job.
        }
    }
}</pre>
@endverbatim
        <h2 id="blocks">blocks(): a block for the page builder</h2>
        <p>Return your blocks as <code>[new NoteBlock($this)]</code>. Each one extends <code>App\Plugins\PluginBlock</code> and says its <code>name()</code>, <code>label()</code>, <code>icon()</code> and <code>view()</code>, the <code>fields()</code> the owner can edit with their <code>rules()</code>, and in <code>show($section, $settings)</code> what the view gets. Null there means that there is nothing to show. The style options, the draft and publishing are the same as for every other block.</p>
        <p>The block can be added, and is on the store, only while the plugin is on. Turning the plugin off keeps the block in the owner's pages, so it is back when the plugin is turned on again. <code>app/Plugins/TrustBadges</code> is a small example.</p>

        <h2 id="shop-event">shopEvent(): what a shopper does</h2>
        <p>Called when a shopper adds to the cart (<code>ShopEvent::ADDED_TO_CART</code>) or finishes the checkout (<code>ShopEvent::ORDER_PLACED</code>), during their own request. The event has a <code>name</code>, a <code>currency</code>, the <code>value</code> of the goods, the <code>items</code> (each with <code>id</code>, <code>name</code>, <code>variant</code>, <code>price</code> and <code>qty</code>) and, for an order, the <code>order</code>.</p>
        <p>It is meant for scripts in the shopper's browser. The array you return goes to the script of your <code>headView()</code>, which hears it as an event on <code>document</code>. The shopper can read it, so put nothing private in it.</p>
        <pre class="{{ $pre }}" tabindex="0">document.addEventListener('plugin:gift-notes', (event) => {
    console.log(event.detail);   // what shopEvent() returned
});</pre>

        <h2 id="store-event">storeEvent(): what happens in the store</h2>
        <p>Called for every order and customer, whoever made them: a shopper, the store's staff or a scheduled job. The event has a <code>name</code> (<code>StoreEvent::ORDER_PLACED</code>, <code>ORDER_STATUS_CHANGED</code> or <code>CUSTOMER_CREATED</code>), the <code>store</code>, the <code>subject</code> (the order or the customer) and the <code>previousStatus</code>. It comes after everything is saved. Custom Webhook is built on it.</p>
        <p>Always ask for the settings with <code>$event->store</code>: a scheduled job has no current store. In both hooks, an error is reported to us and never stops the order.</p>
    </div>
</section>
@endsection
