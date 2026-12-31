<?php

namespace Tests\Feature\Orders;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\StockLevel;
use App\Services\Orders\OrderStatus;
use Tests\Support\StoreTestCase;

/** A set of products sold as one: "Gift Set" is 2 mugs and 1 red scarf. */
class BundleTest extends StoreTestCase
{
    private Product $mug;

    private Product $scarf;

    private ProductVariant $red;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mug = $this->goods('Mug', 10);
        $this->scarf = $this->goods('Scarf', 0);
        $this->red = $this->scarf->variants()->create(['name' => 'Size', 'value' => 'Long', 'price_adjustment' => 0, 'stock_qty' => 4]);
        $this->scarf->variants()->create(['name' => 'Size', 'value' => 'Short', 'price_adjustment' => 0, 'stock_qty' => 100]);
    }

    private function goods(string $name, int $stock): Product
    {
        return Product::create(['name' => $name, 'slug' => strtolower($name), 'price' => 15, 'stock_qty' => $stock, 'sku' => strtoupper($name), 'category_id' => Category::firstOrFail()->id, 'status' => 'active']);
    }

    private function form(array $change = []): array
    {
        return $change + ['name' => 'Gift Set', 'product_type' => 'bundle', 'price' => 30, 'sku' => 'SET', 'category_id' => $this->mug->category_id, 'status' => 'active', 'bundle_items' => [
            3 => ['product_id' => $this->mug->id, 'variant_id' => '', 'qty' => 2],
            7 => ['product_id' => $this->scarf->id, 'variant_id' => $this->red->id, 'qty' => 1],
        ]];
    }

    private function bundle(): Product
    {
        $this->asOwner()->post($this->url('admin/products'), $this->form())->assertSessionHasNoErrors();

        return Product::where('sku', 'SET')->sole();
    }

    private function buy(array $lines)
    {
        foreach ($lines as [$product, $qty]) {
            $this->post($this->url('cart/add'), ['product_id' => $product->id, 'qty' => $qty])->assertSessionHasNoErrors();
        }

        return $this->post($this->url('checkout/place'), ['email' => 'omar@shopper.test', 'name' => 'Omar', 'phone' => '1', 'address' => 'x', 'country_code' => 'US', 'shipping_method_id' => ShippingMethod::first()->id]);
    }

    /** Mugs and red scarves that are left. */
    private function left(): array
    {
        return [$this->mug->fresh()->stock_qty, $this->red->fresh()->stock_qty];
    }

    public function test_it_is_one_line_in_the_order_and_takes_its_products_out_of_stock(): void
    {
        $bundle = $this->bundle();
        $this->assertSame([4, 4, 4], [$bundle->stock_qty, $bundle->availableStock(), $bundle->maxPerLine()]);
        $this->shop('product/gift-set')->assertOk()->assertSee('In this bundle')->assertSee('Scarf (Size: Long)')->assertSee('In Stock (4)')->assertSee('schema.org/InStock', false);
        $this->buy([[$bundle, 3]])->assertSessionHasNoErrors();
        $order = Order::sole();
        $item = $order->items()->sole();
        $this->assertSame([$bundle->id, 3, '30.00', ['6 × Mug', '3 × Scarf (Size: Long)']], [$item->product_id, $item->qty, $item->price, $item->contents()]);
        $this->assertSame([4, 1], $this->left());
        $this->assertSame(1, $bundle->fresh()->stock_qty);
        $this->assertFalse(StockLevel::where('product_id', $bundle->id)->exists());
        foreach (["admin/orders/{$order->id}", "admin/orders/{$order->id}/packing-slip", "admin/orders/{$order->id}/invoice"] as $page) {
            $this->asOwner()->get($this->url($page))->assertOk()->assertSee('Gift Set')->assertSee('6 × Mug');
        }

        // The set changes later: this order gives back what it took.
        $this->put($this->url("admin/products/{$bundle->id}"), $this->form(['bundle_items' => [['product_id' => $this->mug->id, 'qty' => 5]]]))->assertSessionHasNoErrors();
        $this->assertSame(0, $bundle->fresh()->stock_qty);
        OrderStatus::change($order, 'cancelled');
        $this->assertSame([10, 4], $this->left());
        OrderStatus::change($order, 'processing');
        $this->assertSame([4, 1], $this->left());

        // One of the three comes back.
        OrderStatus::change($order, 'completed');
        $this->post($this->url("admin/orders/{$order->id}/returns"), ['items' => [$item->id => 1], 'reason' => 'x'])->assertSessionHasNoErrors();
        $return = $order->returns()->sole();
        $this->patch($this->url("admin/returns/{$return->id}/answer"), ['answer' => 'approve']);
        $this->patch($this->url("admin/returns/{$return->id}/refund"), ['refund_amount' => 0, 'restock' => 1])->assertSessionHas('success');
        $this->assertSame([6, 2], $this->left());
    }

    public function test_it_is_sold_out_as_soon_as_one_of_its_products_is(): void
    {
        $bundle = $this->bundle();
        $this->red->update(['stock_qty' => 0]);
        $this->shop('product/gift-set')->assertSee('Out of Stock');
        $this->post($this->url('cart/add'), ['product_id' => $bundle->id, 'qty' => 1])->assertSessionHas('error');

        // Together with loose mugs there aren't enough: 3 sets and 5 mugs ask for 11 of 10.
        $this->red->update(['stock_qty' => 4]);
        $this->buy([[$bundle, 3], [$this->mug, 5]]);
        $this->assertSame([0, [10, 4]], [Order::count(), $this->left()]);
        $this->assertStringContainsString('10 left of Mug', json_encode(session()->all()));
        $this->post($this->url('cart/update'), ['cart_key' => $this->mug->id . '_none', 'qty' => 4]);
        $this->buy([])->assertSessionHasNoErrors();
        $this->assertSame([0, 1], $this->left());

        // In person as well.
        $this->mug->update(['stock_qty' => 2]);
        $sell = fn ($qty) => $this->asOwner()->post($this->url('admin/orders/in-person'), ['key' => (string) \Illuminate\Support\Str::uuid(), 'lines' => [['product_id' => $bundle->id, 'qty' => $qty, 'price' => 25]], 'country_code' => 'US', 'payment_method' => 'cash']);
        $sell(2)->assertSessionHasErrors('lines');
        $sell(1)->assertSessionHasNoErrors();
        $this->assertSame([0, 0], $this->left());
    }

    public function test_the_form_wants_products_with_a_stock_of_this_store(): void
    {
        $send = fn (array $items) => $this->asOwner()->post($this->url('admin/products'), $this->form(['bundle_items' => $items]));
        $send([])->assertSessionHasErrors('bundle_items');
        $send([['product_id' => $this->mug->id, 'qty' => 1]])->assertSessionHasErrors('bundle_items');
        $send([['product_id' => $this->mug->id, 'qty' => 0]])->assertSessionHasErrors('bundle_items.0.qty');
        $send([['product_id' => $this->scarf->id, 'qty' => 2]])->assertSessionHasErrors('bundle_items');
        $send([['product_id' => $this->mug->id, 'variant_id' => $this->red->id, 'qty' => 2]])->assertSessionHasErrors('bundle_items');
        $this->makeStore('rival');
        $send([['product_id' => Product::withoutGlobalScopes()->where('tenant_id', '!=', $this->tenant->id)->value('id'), 'qty' => 2]])->assertSessionHasErrors('bundle_items');
        app()->instance('tenant', $this->tenant);
        $this->assertFalse(Product::where('sku', 'SET')->exists());

        $bundle = $this->bundle();
        $this->put($this->url("admin/products/{$bundle->id}"), $this->form(['bundle_items' => [['product_id' => $bundle->id, 'qty' => 2]]]))->assertSessionHasErrors('bundle_items');
        $this->get($this->url("admin/products/{$bundle->id}/edit"))->assertOk()->assertSee('Scarf (Size: Long)');
        $this->get($this->url('admin/products'))->assertSee('Bundle · 4 left');
        $this->get($this->url("admin/products/{$bundle->id}/stock"))->assertNotFound();
        $this->getJson($this->url('admin/products/goods?q=s'))->assertOk()->assertJsonFragment(['label' => 'Scarf (Size: Long)'])->assertJsonMissing(['label' => 'Gift Set']);
        $this->post($this->url("admin/products/{$bundle->id}/duplicate"));
        $this->assertSame(4, Product::latest('id')->first()->stock_qty);
    }

    public function test_a_product_in_a_bundle_stays_what_it_is(): void
    {
        $bundle = $this->bundle();
        $this->asOwner()->delete($this->url("admin/products/{$this->mug->id}"))->assertSessionHas('error');
        $this->post($this->url('admin/products/bulk'), ['action' => 'delete', 'ids' => [$this->mug->id]])->assertSessionHas('error');
        $this->assertNotNull($this->mug->fresh());
        $this->put($this->url("admin/products/{$this->mug->id}"), $this->form(['name' => 'Mug', 'sku' => 'MUG', 'bundle_items' => [['product_id' => $this->scarf->id, 'variant_id' => $this->red->id, 'qty' => 2]]]))->assertSessionHasErrors('product_type');
        // Hidden is fine: it is only sold in the set then.
        $this->mug->update(['status' => 'inactive']);
        $this->assertSame(4, $bundle->fresh()->stock_qty);

        // A variant can go; the set can't be sold until another is chosen.
        $this->red->delete();
        $this->assertSame(0, $bundle->fresh()->stock_qty);
        $this->get($this->url("admin/products/{$bundle->id}/edit"))->assertOk()->assertSee('be sold until you choose again');
        $this->put($this->url("admin/products/{$bundle->id}"), $this->form(['bundle_items' => [['product_id' => $this->mug->id, 'qty' => 2]]]))->assertSessionHasNoErrors();
        $this->assertSame(5, $bundle->fresh()->stock_qty);
        $this->delete($this->url("admin/products/{$bundle->id}"))->assertSessionHas('success');
        $this->delete($this->url("admin/products/{$this->mug->id}"))->assertSessionHas('success');
    }
}
