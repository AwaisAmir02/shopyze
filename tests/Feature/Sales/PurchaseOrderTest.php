<?php

namespace Tests\Feature\Sales;

use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\StockLevel;
use App\Models\Supplier;
use App\Services\Inventory\LowStock;
use Tests\Support\StoreTestCase;

class PurchaseOrderTest extends StoreTestCase
{
    private Product $mug;

    private ProductVariant $long;

    private Location $warehouse;

    protected function setUp(): void
    {
        parent::setUp();
        Product::query()->get()->each(function ($product) {
            $product->update(['stock_qty' => 50]);
            $product->variants->each->update(['stock_qty' => 50]);
        });
        $this->mug = $this->goods('Mug', 3);
        $this->long = $this->goods('Scarf', 0)->variants()->create(['name' => 'Size', 'value' => 'Long', 'price_adjustment' => 0, 'stock_qty' => 1]);
        $this->warehouse = Location::create(['name' => 'Warehouse']);
    }

    private function goods(string $name, int $stock, array $change = []): Product
    {
        return Product::create($change + ['name' => $name, 'slug' => strtolower($name), 'price' => 15, 'stock_qty' => $stock, 'sku' => strtoupper($name), 'category_id' => Category::firstOrFail()->id, 'status' => 'active']);
    }

    private function form(array $change = []): array
    {
        return $change + ['supplier_id' => 'new', 'supplier_name' => 'Clay & Co', 'location_id' => $this->warehouse->id, 'expected_on' => '2027-02-01', 'items' => [
            ['product_id' => $this->mug->id, 'variant_id' => '', 'qty' => 20, 'cost' => 4.5],
            ['product_id' => $this->long->product_id, 'variant_id' => $this->long->id, 'qty' => 10, 'cost' => 6],
        ]];
    }

    private function setStatus(PurchaseOrder $order, string $to)
    {
        return $this->asOwner()->patch($this->url("admin/purchase-orders/{$order->id}/status"), ['status' => $to]);
    }

    private function at(Location $location, ?ProductVariant $variant = null): int
    {
        return (int) StockLevel::where(['location_id' => $location->id, 'product_id' => $variant->product_id ?? $this->mug->id, 'variant_id' => $variant?->id])->value('qty');
    }

    public function test_what_was_ordered_goes_into_the_stock_of_its_location_once(): void
    {
        $this->asOwner()->post($this->url('admin/purchase-orders'), $this->form())->assertSessionHasNoErrors();
        $order = PurchaseOrder::sole();
        $this->assertSame(['PO-0001', 'draft', 150.0, 'Clay & Co'], [$order->name(), $order->status, $order->total(), Supplier::sole()->name]);
        $this->setStatus($order, 'received')->assertSessionHas('error');
        $this->setStatus($order, 'ordered')->assertSessionHas('success');
        $this->get($this->url('admin/purchase-orders?status=ordered'))->assertOk()->assertSee('PO-0001')->assertSee('30 pieces for Warehouse')->assertSee('$150.00');
        $this->get($this->url('admin/purchase-orders?status=draft'))->assertDontSee('PO-0001');

        // Fewer came.
        $this->put($this->url("admin/purchase-orders/{$order->id}"), $this->form(['supplier_id' => Supplier::sole()->id, 'items' => [['product_id' => $this->mug->id, 'qty' => 18, 'cost' => 4.5], $this->form()['items'][1]]]))->assertSessionHasNoErrors();
        $this->setStatus($order, 'received')->assertSessionHas('success');
        $this->setStatus($order, 'received')->assertSessionHas('error');
        $this->assertSame([18, 10, 3, 1], [$this->at($this->warehouse), $this->at($this->warehouse, $this->long), $this->mug->fresh()->stock_qty, $this->long->fresh()->stock_qty]);

        // It stays as it is from now on.
        $this->setStatus($order, 'draft')->assertSessionHas('error');
        $this->put($this->url("admin/purchase-orders/{$order->id}"), $this->form())->assertStatus(409);
        $this->delete($this->url("admin/purchase-orders/{$order->id}"))->assertSessionHas('error');
        $this->delete($this->url('admin/suppliers/' . Supplier::sole()->id))->assertSessionHas('success');
        $this->get($this->url("admin/purchase-orders/{$order->id}/edit"))->assertOk()->assertSee('18 × Mug')->assertSee('Clay &amp; Co', false)->assertDontSee('Mark as');
        $this->assertSame([18, 'received'], [$this->at($this->warehouse), $order->fresh()->status]);
    }

    public function test_nothing_is_received_when_a_line_or_the_location_is_gone(): void
    {
        $this->asOwner()->post($this->url('admin/purchase-orders'), $this->form())->assertSessionHasNoErrors();
        $order = PurchaseOrder::sole();
        $this->setStatus($order, 'ordered');
        $this->long->product->variants()->create(['name' => 'Size', 'value' => 'Short', 'price_adjustment' => 0, 'stock_qty' => 9]);
        $this->long->delete();
        $this->setStatus($order, 'received')->assertSessionHasErrors('items');
        $order->items()->whereNull('variant_id')->where('product_id', '!=', $this->mug->id)->delete();
        $this->warehouse->delete();
        $this->setStatus($order, 'received')->assertSessionHasErrors('location_id');
        $this->assertSame([3, 'ordered'], [$this->mug->fresh()->stock_qty, $order->fresh()->status]);
        $this->setStatus($order, 'draft')->assertSessionHas('success');
        $this->assertNull($order->fresh()->ordered_at);
        $this->delete($this->url("admin/purchase-orders/{$order->id}"))->assertRedirect($this->url('admin/purchase-orders'));
        $this->assertSame(0, PurchaseOrder::count());
    }

    public function test_the_dashboard_shows_what_is_nearly_gone_with_a_link_to_order_it(): void
    {
        $this->goods('Shelved', 0, ['status' => 'inactive']);
        $this->goods('Plenty', 6);
        $this->goods('Haircut', 0, ['product_type' => 'service', 'duration_minutes' => 30]);
        $low = fn () => LowStock::of($this->tenant->id, 8)->map(fn ($good) => "{$good->label}: {$good->qty}+{$good->coming}")->all();
        $this->assertSame(['Scarf (Size: Long): 1+0', 'Mug: 3+0'], $low());
        $goods = "{$this->mug->id}_";
        $this->asOwner()->get($this->url('admin'))->assertOk()->assertSee('Low Stock')->assertSee('3 left')->assertSee('goods=' . $goods, false);
        $this->get($this->url("admin/purchase-orders/create?goods={$goods},{$this->long->product_id}_{$this->long->id},999999_,x"))->assertOk()
            ->assertSee('&quot;label&quot;:&quot;Mug&quot;', false)->assertSee('Scarf (Size: Long)');

        $this->post($this->url('admin/purchase-orders'), $this->form())->assertSessionHasNoErrors();
        $this->setStatus(PurchaseOrder::sole(), 'ordered');
        $this->assertSame(['Scarf (Size: Long): 1+10', 'Mug: 3+20'], $low());
        // The next one starts with what it cost the last time.
        $this->get($this->url("admin/purchase-orders/create?goods={$goods}"))->assertSee('&quot;cost&quot;:&quot;4.50&quot;', false);
        $this->getJson($this->url('admin/products/goods?q=mug'))->assertJsonFragment(['cost' => '4.50']);

        $this->mug->update(['stock_qty' => 6]);
        $this->long->update(['stock_qty' => 6]);
        $this->get($this->url('admin'))->assertDontSee('Low Stock');
    }

    public function test_the_form_and_other_stores(): void
    {
        $send = fn (array $change) => $this->asOwner()->post($this->url('admin/purchase-orders'), $this->form($change));
        $send(['items' => []])->assertSessionHasErrors('items');
        $send(['supplier_name' => ''])->assertSessionHasErrors('supplier_name');
        $send(['supplier_id' => 999999])->assertSessionHasErrors('supplier_id');
        $send(['items' => [['product_id' => $this->mug->id, 'qty' => 1, 'cost' => -1]]])->assertSessionHasErrors('items.0.cost');
        $send([])->assertSessionHasNoErrors();
        $send(['supplier_name' => 'clay & co'])->assertSessionHasNoErrors();
        $this->assertSame([1, 2], [Supplier::count(), (int) PurchaseOrder::max('number')]);
        $this->post($this->url('admin/suppliers'), ['name' => 'Clay & Co'])->assertSessionHasErrors('name');
        $this->get($this->url('admin/suppliers'))->assertOk()->assertSee('2 purchase orders');

        $order = PurchaseOrder::first();
        [$rival, $boss] = $this->makeStore('rival');
        app()->instance('tenant', $rival);
        $this->actingAs($boss, 'client')->get($this->url("admin/purchase-orders/{$order->id}/edit", 'rival'))->assertNotFound();
        $this->patch($this->url("admin/purchase-orders/{$order->id}/status", 'rival'), ['status' => 'ordered'])->assertNotFound();
        $this->post($this->url('admin/purchase-orders', 'rival'), $this->form())->assertSessionHasErrors('location_id');
        $this->post($this->url('admin/purchase-orders', 'rival'), $this->form(['location_id' => Location::defaultOf($rival->id)->id]))->assertSessionHasErrors('items');
    }
}
