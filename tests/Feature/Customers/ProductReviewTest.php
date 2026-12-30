<?php

namespace Tests\Feature\Customers;

use App\Mail\Orders\ReviewRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Services\Orders\OrderStatus;
use App\Services\Orders\OrderWriter;
use App\Support\TenantUrl;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Support\StoreTestCase;

/** Reviews of products by who bought them. */
class ProductReviewTest extends StoreTestCase
{
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->product = Product::firstOrFail();
        $this->product->update(['stock_qty' => 50]);
        $this->travelTo('2027-01-10 07:00:00');
        $this->tenant->subscriptions()->update(['ends_at' => '2030-01-01']);
    }

    private function order(string $email = 'omar@shopper.test', string $name = 'Omar Khan'): Order
    {
        return OrderWriter::write(['customer_id' => OrderWriter::customer($email, $name)->id, 'currency_code' => 'USD', 'subtotal' => 50, 'shipping_cost' => 0, 'tax_cost' => 0, 'total' => 50, 'shipping_address' => 'x'],
            [['product_id' => $this->product->id, 'variant_id' => null, 'qty' => 1, 'price' => 50]]);
    }

    private function link(Order $order): string
    {
        return TenantUrl::forTenant($this->tenant, URL::signedRoute('storefront.review', ['order' => $order->id], absolute: false));
    }

    private function review(Order $order, array $change = [])
    {
        return $this->post($this->link($order), $change + ['product_id' => $this->product->id, 'rating' => 4, 'name' => 'Omar', 'body' => 'Very <b>soft</b>']);
    }

    private function ask(): void
    {
        app()->forgetInstance('tenant');
        $this->artisan('reviews:ask')->assertSuccessful();
        app()->instance('tenant', $this->tenant);
    }

    public function test_customers_are_asked_once_some_days_after_the_order_is_completed(): void
    {
        $order = $this->order();
        $left = $this->order('left@shopper.test');
        $left->customer->forceFill(['unsubscribed_at' => now()])->save();
        foreach ([$order, $left] as $one) {
            OrderStatus::change($one, 'completed');
        }
        $open = $this->order('open@shopper.test');
        $this->travel(5)->days();
        $this->ask();
        Mail::assertNotQueued(ReviewRequest::class);

        $this->asOwner()->put($this->url('admin/reviews/settings'), ['ask' => 1, 'review_request_days' => 0])->assertSessionHasErrors('review_request_days');
        $this->put($this->url('admin/reviews/settings'), ['ask' => 1, 'review_request_days' => 6])->assertSessionHasNoErrors();
        $this->ask();
        Mail::assertNotQueued(ReviewRequest::class);
        $this->travel(1)->days();
        $this->ask();
        $this->ask();
        Mail::assertQueued(ReviewRequest::class, 1);
        Mail::assertQueued(ReviewRequest::class, fn ($mail) => $mail->hasTo('omar@shopper.test') && $mail->assertSeeInHtml($this->link($order))->assertSeeInHtml($this->product->name)->assertSeeInHtml('unsubscribe/')->assertDontSeeInHtml('GetShopyze'));
        $this->put($this->url('admin/reviews/settings'), [])->assertSessionHasNoErrors();
        $this->assertNull($this->tenant->fresh()->review_request_days);
    }

    public function test_only_who_bought_it_reviews_it_and_the_store_approves(): void
    {
        $order = $this->order();
        $this->get($this->url("review/{$order->id}"))->assertForbidden();
        $this->get($this->link($order))->assertOk()->assertSee($this->product->name)->assertSee('value="Omar"', false)->assertDontSee('omar@shopper.test');
        $other = Product::create(['name' => 'Other', 'slug' => 'other', 'price' => 1, 'stock_qty' => 5, 'sku' => 'O', 'category_id' => $this->product->category_id, 'status' => 'active']);
        $this->review($order, ['product_id' => $other->id])->assertSessionHasErrors('product_id');
        $this->review($order, ['rating' => 6])->assertSessionHasErrors('rating');
        $this->review($order)->assertSessionHasNoErrors()->assertRedirect($this->link($order));
        $review = ProductReview::sole();
        $page = "product/{$this->product->slug}";
        $this->assertSame([ProductReview::PENDING, 0], [$review->status, $this->product->fresh()->rating_count]);
        $this->shop($page)->assertDontSee('Customer Reviews')->assertDontSee('aggregateRating');

        $this->asOwner()->get($this->url('admin/reviews'))->assertOk()->assertSee('Very <b>soft</b>')->assertSee('omar@shopper.test')->assertSee('To approve');
        $this->patch($this->url("admin/reviews/{$review->id}"), ['status' => 'approved'])->assertSessionHas('success');
        $second = $this->order('sana@shopper.test', 'Sana');
        $this->review($second, ['rating' => 5, 'name' => 'Sana', 'body' => '']);
        $this->patch($this->url('admin/reviews/' . ProductReview::where('name', 'Sana')->value('id')), ['status' => 'approved']);
        $this->assertSame([4.5, 2], [$this->product->fresh()->rating_avg, $this->product->fresh()->rating_count]);
        $html = $this->shop($page)->assertSee('Customer Reviews')->assertSee('4.5 out of 5')->assertSee('Very <b>soft</b>')->assertDontSee('omar@shopper.test')->getContent();
        $this->assertStringContainsString('"aggregateRating":{"@type":"AggregateRating","ratingValue":4.5,"reviewCount":2}', preg_replace('/\s+(?=["}])|(?<=:)\s+/', '', $html));
        $this->shop('/?sort=price_low')->assertSee('(2)')->assertDontSee('(4.0)');

        // Changing it needs a new look; hiding and deleting take it out of the average.
        $this->review($order, ['rating' => 1]);
        $this->assertSame([2, 1], [ProductReview::count(), $this->product->fresh()->rating_count]);
        $this->asOwner()->delete($this->url('admin/reviews/' . ProductReview::where('name', 'Sana')->value('id')));
        $this->assertSame([null, 0], [$this->product->fresh()->rating_avg, $this->product->fresh()->rating_count]);
    }

    public function test_a_store_can_show_reviews_at_once_and_sees_only_its_own(): void
    {
        $this->asOwner()->put($this->url('admin/reviews/settings'), ['auto_approve_reviews' => 1]);
        $order = $this->order();
        $this->review($order);
        $this->assertSame(1, $this->product->fresh()->rating_count);
        $this->post($this->url("admin/products/{$this->product->id}/duplicate"));
        $this->assertSame(0, Product::latest('id')->first()->rating_count);
        OrderStatus::change($order, 'cancelled');
        $this->get($this->link($order))->assertNotFound();

        [$other, $owner] = $this->makeStore('other');
        app()->instance('tenant', $other);
        $this->actingAs($owner, 'client')->get($this->url('admin/reviews', 'other'))->assertOk()->assertDontSee('omar@shopper.test');
        $this->delete($this->url('admin/reviews/' . ProductReview::withoutGlobalScopes()->value('id'), 'other'))->assertNotFound();
    }
}
