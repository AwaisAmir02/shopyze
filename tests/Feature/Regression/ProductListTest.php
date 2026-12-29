<?php

namespace Tests\Feature\Regression;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Tests\Support\StoreTestCase;

class ProductListTest extends StoreTestCase
{
    private Category $shoes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->shoes = Category::create(['name' => 'Shoes', 'slug' => 'shoes']);
        $boots = Category::create(['name' => 'Boots', 'slug' => 'boots', 'parent_id' => $this->shoes->id]);
        foreach ([['Alpha Shoe', 'SH-1', 30, $this->shoes, 'active'], ['Beta Boot', 'SH-2', 10, $boots, 'inactive'], ['Gamma 100% Wool', 'W_3', 20, Product::first()->category, 'active']] as [$name, $sku, $price, $category, $status]) {
            Product::create(['name' => $name, 'slug' => \Str::slug($name), 'sku' => $sku, 'price' => $price, 'stock_qty' => 9, 'status' => $status, 'category_id' => $category->id]);
        }
    }

    private function list(string $query)
    {
        return $this->asOwner()->get($this->url("admin/products?{$query}"))->assertOk();
    }

    public function test_search_filters_and_sorting(): void
    {
        $this->list('search=beta')->assertSee('Beta Boot')->assertDontSee('Alpha Shoe');
        $this->list('search=SH-')->assertSee('Beta Boot')->assertSee('Alpha Shoe')->assertDontSee('Gamma');
        $this->list('search=' . urlencode('0%'))->assertSee('Gamma 100% Wool')->assertDontSee('Alpha Shoe');
        $this->list('search=_')->assertSee('Gamma')->assertDontSee('Alpha Shoe');
        $this->list("category={$this->shoes->id}")->assertSee('Alpha Shoe')->assertSee('Beta Boot')->assertDontSee('Gamma');
        $this->list("category={$this->shoes->id}&status=active")->assertSee('Alpha Shoe')->assertDontSee('Beta Boot');
        $this->list("category={$this->shoes->id}&sort=price")->assertSeeInOrder(['Beta Boot', 'Alpha Shoe']);
        $this->list("category={$this->shoes->id}&sort=-price")->assertSeeInOrder(['Alpha Shoe', 'Beta Boot'])->assertSee('aria-sort="descending"', false);
        $this->list('search=nothing-like-it')->assertSee('No products match these filters.');
        $this->list('search[]=x&sort[]=y&category[]=1&status[]=2');
        $this->list('sort=password');
    }

    public function test_pages_keep_the_filters(): void
    {
        for ($i = 0; $i < 16; $i++) {
            Product::create(['name' => "Many {$i}", 'slug' => "many-{$i}", 'sku' => "M{$i}", 'price' => 1, 'stock_qty' => 1, 'status' => 'active', 'category_id' => $this->shoes->id]);
        }
        $this->list('search=Many&sort=name')->assertSee('search=Many&amp;sort=name&amp;page=2', false);
    }

    public function test_bulk_status_and_delete(): void
    {
        [$alpha, $beta, $gamma] = Product::whereIn('sku', ['SH-1', 'SH-2', 'W_3'])->orderBy('id')->get()->all();
        $bulk = fn (string $action, array $ids) => $this->from($this->url('admin/products?status=active'))->post($this->url('admin/products/bulk'), ['action' => $action, 'ids' => $ids]);
        [$other, $otherOwner] = $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        $foreign = Product::withoutGlobalScopes()->where('tenant_id', $other->id)->first();

        $this->asOwner();
        $bulk('deactivate', [$alpha->id, $gamma->id, $foreign->id])->assertRedirect($this->url('admin/products?status=active'))->assertSessionHas('success', '2 products set to inactive.');
        $this->assertSame(['inactive', 'inactive', 'active'], [$alpha->fresh()->status, $gamma->fresh()->status, Product::withoutGlobalScopes()->find($foreign->id)->status]);
        $bulk('activate', [$alpha->id]);
        $this->assertSame('active', $alpha->fresh()->status);
        $bulk('delete', [])->assertSessionHasErrors('ids');
        $bulk('publish', [$alpha->id])->assertSessionHasErrors('action');

        // An ordered product stays, the others go.
        $customer = Customer::create(['name' => 'C', 'email' => 'c@x.test', 'password' => 'password']);
        $order = Order::create(['customer_id' => $customer->id, 'order_number' => 'T1', 'status' => 'pending', 'subtotal' => 1, 'total' => 1, 'payment_status' => 'pending', 'shipping_address' => 'x']);
        $order->items()->create(['product_id' => $alpha->id, 'qty' => 1, 'price' => 1]);

        $this->actingAs($this->makeStaff(), 'client');
        $bulk('delete', [$beta->id])->assertForbidden();
        $this->get($this->url('admin/products'))->assertOk()->assertDontSee('value="delete"', false);

        $this->asOwner();
        $bulk('delete', [$alpha->id, $beta->id, $gamma->id, $foreign->id])->assertSessionHas('success', '2 products removed from catalog.')
            ->assertSessionHas('error', fn ($text) => str_contains($text, 'Alpha Shoe'));
        $this->assertSame([$alpha->id], Product::whereIn('id', [$alpha->id, $beta->id, $gamma->id])->pluck('id')->all());
        $this->assertNotNull(Product::withoutGlobalScopes()->find($foreign->id));
    }
}
