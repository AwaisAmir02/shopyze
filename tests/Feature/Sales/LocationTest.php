<?php

namespace Tests\Feature\Sales;

use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockTransfer;
use App\Services\Inventory\Stock;
use App\Services\Orders\OrderWriter;
use Tests\Support\StoreTestCase;

/** Goods at more than one place. */
class LocationTest extends StoreTestCase
{
    private Product $product;
    private Location $main;

    protected function setUp(): void
    {
        parent::setUp();
        $this->product = Product::firstOrFail();
        $this->product->update(['stock_qty' => 10]);
        $this->main = Location::sole();
    }

    private function at(Location $location, ?int $variant = null): int
    {
        return (int) StockLevel::where(['location_id' => $location->id, 'product_id' => $this->product->id, 'variant_id' => $variant])->value('qty');
    }

    public function test_every_store_has_a_default_location_with_its_stock(): void
    {
        $this->assertTrue($this->main->is_default);
        $this->assertSame([10, 10], [$this->at($this->main), $this->product->fresh()->stock_qty]);
        $this->makeStore('other');
        $this->assertSame(2, Location::withoutGlobalScopes()->count());
        $this->assertSame(1, StockLevel::where('product_id', $this->product->id)->count());
    }

    public function test_only_the_default_location_is_for_sale(): void
    {
        $this->asOwner()->post($this->url('admin/locations'), ['name' => 'Warehouse'])->assertSessionHasNoErrors();
        $warehouse = Location::where('name', 'Warehouse')->sole();
        $this->post($this->url('admin/locations'), ['name' => 'Warehouse'])->assertSessionHasErrors('name');

        $this->put($this->url("admin/products/{$this->product->id}/stock"), [
            'stock' => [0 => [$this->main->id => 0, $warehouse->id => 7]], 'was' => [0 => [$this->main->id => 10, $warehouse->id => 0]],
        ])->assertSessionHasNoErrors();
        $this->assertSame([0, 7], [$this->at($this->main), $this->at($warehouse)]);
        $this->shop("product/{$this->product->slug}")->assertSee('Out of Stock');
        $this->post($this->url('cart/add'), ['product_id' => $this->product->id, 'qty' => 1])->assertSessionHas('error');

        $this->asOwner()->patch($this->url("admin/locations/{$warehouse->id}/default"));
        $this->assertSame(1, Location::where('is_default', true)->count());
        $this->shop("product/{$this->product->slug}")->assertSee('In Stock (7)');
        $this->assertCount(1, OrderWriter::lockStock([['product_id' => $this->product->id, 'variant_id' => null, 'qty' => 8, 'name' => 'x']]));
        OrderWriter::takeOut([['product_id' => $this->product->id, 'variant_id' => null, 'qty' => 2]]);
        $this->assertSame([0, 5], [$this->at($this->main), $this->at($warehouse)]);
        $this->asOwner()->get($this->url('admin/products?sort=stock'))->assertOk()->assertSee('5 left');
    }

    public function test_a_sale_while_the_stock_screen_was_open_is_kept(): void
    {
        OrderWriter::takeOut([['product_id' => $this->product->id, 'variant_id' => null, 'qty' => 3]]);
        $this->asOwner()->put($this->url("admin/products/{$this->product->id}/stock"), ['stock' => [0 => [$this->main->id => 15]], 'was' => [0 => [$this->main->id => 10]]]);
        $this->assertSame(12, $this->at($this->main));
        $this->assertTrue(ActivityLog::where('action', 'stock.changed')->exists());
    }

    public function test_stock_is_transferred_and_written_down(): void
    {
        $red = $this->product->variants()->create(['name' => 'Color', 'value' => 'Red', 'stock_qty' => 6]);
        $shop = Location::create(['name' => 'Shop']);
        $url = $this->url("admin/products/{$this->product->id}/stock/transfer");
        $move = ['variant_id' => $red->id, 'from' => $this->main->id, 'to' => $shop->id, 'qty' => 4, 'note' => 'For the weekend'];

        $this->asOwner()->post($url, $move)->assertSessionHasNoErrors();
        $this->assertSame([2, 4, 10], [$this->at($this->main, $red->id), $this->at($shop, $red->id), $this->at($this->main)]);
        $this->post($url, $move)->assertSessionHasErrors('qty');
        $this->post($url, ['to' => $this->main->id] + $move)->assertSessionHasErrors('to');
        $this->post($url, ['variant_id' => 999] + $move)->assertNotFound();
        [$other] = $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        $this->post($url, ['to' => Location::defaultOf($other->id)->id] + $move)->assertSessionHasErrors('to');

        $transfer = StockTransfer::sole();
        $this->assertSame([4, 'Main location', 'Shop', 'Owner', 'For the weekend'], [$transfer->qty, $transfer->from_name, $transfer->to_name, $transfer->by_name, $transfer->note]);
        $this->get($this->url('admin/locations'))->assertOk()->assertSee('For the weekend');
        $this->get($this->url("admin/products/{$this->product->id}/stock"))->assertOk()->assertSee('Color: Red');

        $this->delete($this->url("admin/locations/{$shop->id}"))->assertSessionHas('error');
        $this->delete($this->url("admin/locations/{$this->main->id}"))->assertSessionHas('error');
        Stock::transfer($this->product, $red, $shop, $this->main, 4, 'Owner', null);
        $this->delete($this->url("admin/locations/{$shop->id}"))->assertSessionHas('success');
        $this->assertSame(6, $red->fresh()->stock_qty);
    }

    public function test_a_copy_of_a_product_has_its_stock(): void
    {
        $this->product->variants()->create(['name' => 'Color', 'value' => 'Red', 'stock_qty' => 6]);
        $this->asOwner()->post($this->url("admin/products/{$this->product->id}/duplicate"));
        $copy = Product::latest('id')->first();
        $this->assertSame([10, 6], [$copy->stock_qty, $copy->variants->first()->stock_qty]);
    }
}
