<?php

namespace Tests\Feature\Orders;

use App\Mail\Orders\OrderPlaced;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;
use App\Services\Reports\SalesReport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\Support\StoreTestCase;

class GiftCardTest extends StoreTestCase
{
    private ShippingMethod $method;

    protected function setUp(): void
    {
        parent::setUp();
        TaxSetting::query()->delete();
        ShippingMethod::query()->delete();
        $this->method = ShippingMethod::create(['name' => 'Standard', 'cost' => 5, 'estimated_days' => '3 days']);
        Product::doesntHave('variants')->firstOrFail()->update(['stock_qty' => 100]);
    }

    private function card(float $balance, array $attrs = []): GiftCard
    {
        return GiftCard::create($attrs + ['code' => GiftCard::newCode(), 'currency_code' => 'USD', 'initial_balance' => $balance, 'remaining_balance' => $balance]);
    }

    /** A bag of $45 with delivery. */
    private function bag(): array
    {
        $product = Product::doesntHave('variants')->firstOrFail();

        return ['a' => ['product_id' => $product->id, 'variant_id' => null, 'name' => $product->name, 'variant_name' => null, 'price' => 40, 'qty' => 1, 'image' => '/x.png']];
    }

    private function place()
    {
        return $this->post($this->url('checkout/place'), ['email' => 'sana@shopper.test', 'name' => 'Sana', 'phone' => '0300', 'address' => 'Mall Road', 'country_code' => 'US', 'shipping_method_id' => $this->method->id]);
    }

    private function enter(string $code)
    {
        return $this->withSession(['cart' => $this->bag()])->post($this->url('checkout/gift-card'), ['gift_card_code' => $code]);
    }

    public function test_a_card_pays_part_of_an_order_and_the_rest_of_another(): void
    {
        $card = $this->card(60);
        $this->enter(' ' . strtolower($card->code) . ' ')->assertSessionHas('success');
        $this->get($this->url('checkout'))->assertSee('$60.00 credit')->assertSeeInOrder(['Total:', '$45.00', 'Gift Card:', '$45.00', 'Left to Pay:', '$0.00'])->assertDontSee($card->code);
        $this->place()->assertSessionHasNoErrors()->assertSessionMissing('gift_card');

        $first = Order::sole();
        $this->assertEquals([45, 45, 0.0, 'paid', $card->id], [$first->total, $first->gift_card_amount, $first->amountDue(), $first->payment_status, $first->gift_card_id]);
        $this->assertEquals(15, $card->fresh()->remaining_balance);

        $this->enter($card->code);
        $this->getJson($this->url("checkout/total?country_code=US&shipping_method_id={$this->method->id}"))->assertJson(['total' => '$45.00', 'gift_card' => '$15.00', 'due' => '$30.00']);
        $this->place();
        $second = Order::latest('id')->first();
        $this->assertSame([30.0, 'pending'], [$second->amountDue(), $second->payment_status]);
        $this->assertEquals(0, $card->fresh()->remaining_balance);
        Mail::assertQueued(OrderPlaced::class, fn ($mail) => str_contains($mail->render(), 'please have <strong>$30.00'));
        $this->get($this->url("checkout/confirmation/{$second->order_number}"))->assertSeeInOrder(['Gift Card:', '-$15.00', 'To Pay on Delivery:', '$30.00']);

        // The store collects the rest, and only that is revenue.
        $this->asOwner()->get($this->url("admin/orders/{$second->id}"))->assertSee('Collect <strong class="text-ink">$30.00', false);
        $this->get($this->url('admin'))->assertSee('$30.00 still to collect');
        $this->patch($this->url("admin/orders/{$second->id}/paid"));
        $this->assertSame(30.0, SalesReport::fromInput(7, null, null)->totals()['revenue']);
        $this->get($this->url("admin/gift-cards/{$card->id}"))->assertSee($first->order_number)->assertSee($second->order_number)->assertSee('Used up');
    }

    public function test_a_card_that_cant_pay_is_refused(): void
    {
        foreach (['not active' => ['is_active' => false], 'expired' => ['expires_at' => today()->subDay()], 'no credit left' => ['remaining_balance' => 0], 'another currency' => ['currency_code' => 'PKR']] as $reason => $attrs) {
            $card = $this->card(20);
            $this->enter($card->code)->assertSessionHas('gift_card');
            $card->update($attrs);
            // It stopped working while it was entered: the shopper hears it before ordering.
            $this->place()->assertRedirect($this->url('checkout'))->assertSessionMissing('gift_card');
            $this->assertStringContainsString($reason, session('error'));
            $this->enter($card->code)->assertSessionMissing('gift_card');
            $this->assertStringContainsString($reason, session('error'));
        }
        $this->enter('NOPE-NOPE')->assertSessionHas('error', 'We do not know this gift card code.');
        $this->assertSame(0, Order::count());
        $this->enter($this->card(20, ['expires_at' => today()])->code)->assertSessionHas('gift_card');
    }

    public function test_credit_spent_elsewhere_never_raises_the_price_unseen(): void
    {
        $card = $this->card(40);
        $this->enter($card->code);
        $this->get($this->url('checkout'));
        $card->update(['remaining_balance' => 10]);
        $this->place()->assertRedirect($this->url('checkout'));
        $this->assertStringContainsString('used elsewhere', session('error'));
        $this->assertSame(0, Order::count());
        $this->get($this->url('checkout'))->assertSee('$10.00 credit');
        $this->place();
        $this->assertSame(35.0, Order::sole()->amountDue());
    }

    public function test_cancelling_an_order_gives_the_credit_back(): void
    {
        $card = $this->card(30);
        $this->enter($card->code);
        $this->place();
        $order = Order::sole();
        $status = fn (string $status) => $this->asOwner()->put($this->url("admin/orders/{$order->id}"), ['status' => $status, 'payment_status' => 'pending'])->assertSessionHasNoErrors();

        $status('cancelled');
        $status('cancelled');
        $this->assertEquals(30, $card->fresh()->remaining_balance);
        $this->get($this->url("admin/orders/{$order->id}"))->assertSee('(given back)')->assertSee("went back to gift card {$card->ending()}");

        // Part was spent since: the order gets what is left.
        $card->update(['remaining_balance' => 12]);
        $status('processing');
        $this->assertEquals([0, 12, 33.0], [$card->fresh()->remaining_balance, $order->fresh()->gift_card_amount, $order->fresh()->amountDue()]);
    }

    public function test_the_store_makes_cards_one_by_one_and_several(): void
    {
        $make = fn (array $data) => $this->asOwner()->post($this->url('admin/gift-cards'), $data);
        $make(['amount' => 25, 'note' => 'For Sana'])->assertSessionHasNoErrors();
        $card = GiftCard::sole();
        $this->assertMatchesRegularExpression('/^([A-HJKMNP-Z2-9]{4}-){3}[A-HJKMNP-Z2-9]{4}$/', $card->code);
        $this->assertEquals([25, 25, 'USD', null], [$card->initial_balance, $card->remaining_balance, $card->currency_code, $card->expires_at]);
        $make(['amount' => 10, 'count' => 3])->assertSessionHasNoErrors();
        $make(['amount' => 10, 'code' => 'eid-2027-x'])->assertSessionHasNoErrors();
        $this->assertSame(5, GiftCard::distinct()->count('code'));
        foreach (['code' => ['amount' => 5, 'code' => 'EID-2027-X'], 'amount' => ['amount' => 0], 'expires_at' => ['amount' => 5, 'expires_at' => '2020-01-01']] as $field => $data) {
            $make($data)->assertSessionHasErrors($field);
        }
        $make(['amount' => 5, 'code' => 'SHORT'])->assertSessionHasErrors('code');
        $make(['amount' => 5, 'code' => 'LONG-ENOUGH', 'count' => 2])->assertSessionHasErrors('code');

        $this->get($this->url('admin/gift-cards'))->assertSee('EID-2027-X')->assertSee('For Sana')->assertSee('$65.00');
        $this->put($this->url("admin/gift-cards/{$card->id}"), ['is_active' => 0, 'remaining_balance' => 999])->assertSessionHasNoErrors();
        $this->assertEquals([false, 25], [$card->fresh()->is_active, $card->fresh()->remaining_balance]);
        $this->assertStringContainsString('EID-2027-X,10.00,10.00,USD,yes,,', $this->get($this->url('admin/gift-cards/export'))->streamedContent());
    }

    public function test_cards_from_a_file(): void
    {
        $import = fn (string $csv) => $this->asOwner()->post($this->url('admin/gift-cards/import'), ['file' => UploadedFile::fake()->createWithContent('cards.csv', $csv)]);
        $import("Code,Amount,Expires,Note\nEID-SANA-1,50,2099-12-31,For Sana\n,25.5,,\n")->assertSessionHasNoErrors()->assertSessionHas('success', '2 gift cards made.');
        $sana = GiftCard::where('code', 'EID-SANA-1')->sole();
        $this->assertSame(['50.00', '2099-12-31', 'For Sana'], [$sana->remaining_balance, $sana->expires_at->format('Y-m-d'), $sana->note]);

        $import("Amount,Code\n10,GOOD-CODE\n-1,\nabc,EID-SANA-1\n5,GOOD-CODE")->assertSessionHasErrors('file');
        $this->assertCount(4, session('errors')->get('file'));
        $import("Code\nGOOD-CODE")->assertSessionHasErrors('file');
        $import("Amount\n")->assertSessionHasErrors('file');
        $this->assertSame(2, GiftCard::count());
    }

    public function test_another_stores_card_is_unknown_here(): void
    {
        [$other] = $this->makeStore('other');
        $theirs = $this->card(50, ['tenant_id' => $other->id]);
        app()->instance('tenant', $this->tenant);
        $this->enter($theirs->code)->assertSessionHas('error', 'We do not know this gift card code.');
        $this->get($this->url('checkout'))->assertDontSee('Have a Gift Card?');
        $this->asOwner()->get($this->url("admin/gift-cards/{$theirs->id}"))->assertNotFound();
        $this->get($this->url('admin/gift-cards'))->assertDontSee($theirs->code);
    }
}
