<?php

namespace Tests\Feature\Regression;

use App\Models\ClientUser;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\Route;
use Tests\Support\StoreTestCase;

/** What each member of staff may open. */
class StaffAreasTest extends StoreTestCase
{
    private const SCREENS = [
        'analytics' => ['analytics'], 'products' => ['products', 'categories', 'products/import', 'locations'], 'orders' => ['orders', 'orders/export', 'abandoned-checkouts', 'orders/drafts', 'orders/in-person', 'bookings', 'subscriptions'],
        'customers' => ['customers', 'customers/segments', 'customers/export', 'companies'], 'coupons' => ['coupons', 'gift-cards'], 'campaigns' => ['campaigns', 'campaigns/create', 'automations', 'automations/create'], 'posts' => ['posts'], 'media' => ['media'],
        'settings' => ['settings', 'settings/tax'], 'support' => ['support'],
    ];

    private function staff(?array $areas): ClientUser
    {
        $staff = $this->makeStaff();
        $staff->forceFill(['areas' => $areas])->save();

        return $staff;
    }

    public function test_staff_open_only_the_areas_they_were_given(): void
    {
        $staff = $this->staff(['posts']);
        $this->assertSame(array_keys(self::SCREENS), array_keys(ClientUser::AREAS));
        foreach (self::SCREENS as $given => $_) {
            $staff->forceFill(['areas' => [$given]])->save();
            $home = $this->actingAs($staff->fresh(), 'client')->get($this->url('admin'))->assertOk();
            foreach (self::SCREENS as $area => $paths) {
                foreach ($paths as $path) {
                    $this->assertSame($area === $given ? 200 : 403, $this->get($this->url("admin/{$path}"))->getStatusCode(), "{$given} opens {$path}");
                }
                $link = 'href="' . $this->url("admin/{$paths[0]}") . '"';
                $area === $given ? $home->assertSee($link, false) : $home->assertDontSee($link, false);
            }
        }
    }

    /** A screen added later has to say who may use it. */
    public function test_every_screen_behind_the_sign_in_has_an_area_or_is_the_owners(): void
    {
        $open = collect(Route::getRoutes())->filter(fn ($route) => str_starts_with((string) $route->getName(), 'client.') && in_array('auth:client', $route->gatherMiddleware(), true))
            ->reject(fn ($route) => collect($route->gatherMiddleware())->contains(fn ($m) => is_string($m) && ($m === 'client.owner' || str_starts_with($m, 'client.permission:'))))
            ->map->getName()->values()->all();
        $this->assertEqualsCanonicalizing(['client.dashboard', 'client.search', 'client.billing'], $open);
    }

    public function test_the_owner_and_staff_from_before_areas_can_use_all(): void
    {
        foreach ([$this->owner, $this->staff(null)] as $user) {
            foreach (array_merge(...array_values(self::SCREENS)) as $path) {
                $this->actingAs($user, 'client')->get($this->url("admin/{$path}"))->assertOk();
            }
        }
        $this->get($this->url('admin/staff'))->assertForbidden();
    }

    public function test_changing_things_needs_the_area_too(): void
    {
        $order = Order::create(['order_number' => 'O1', 'status' => 'pending', 'subtotal' => 10, 'total' => 10, 'payment_status' => 'pending', 'shipping_address' => 'x', 'currency_code' => 'USD']);
        $this->actingAs($this->staff(['products', 'support']), 'client');
        $this->patch($this->url("admin/orders/{$order->id}/paid"))->assertForbidden();
        $this->post($this->url('admin/coupons'), [])->assertForbidden();
        $this->put($this->url('admin/settings/tax'), [])->assertForbidden();
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_the_dashboard_and_search_hide_what_they_may_not_see(): void
    {
        Order::create(['order_number' => 'SECRET1', 'status' => 'pending', 'subtotal' => 777, 'total' => 777, 'payment_status' => 'paid', 'shipping_address' => 'x', 'currency_code' => 'USD']);
        Customer::create(['name' => 'Secretary', 'email' => 's@x.test', 'password' => 'password']);
        Product::first()->update(['name' => 'Secret sauce']);
        $staff = $this->staff(['products']);
        $this->actingAs($staff, 'client')->get($this->url('admin'))->assertOk()->assertDontSee('777')->assertDontSee('SECRET1')->assertDontSee('Revenue')->assertSee('Add New Product')->assertDontSee('Create Discount Coupon');
        $this->get($this->url('admin/search?q=secre&list'))->assertOk()->assertSee('Secret sauce')->assertDontSee('SECRET1')->assertDontSee('Secretary');

        $staff->forceFill(['areas' => ['orders']])->save();
        $this->actingAs($staff->fresh(), 'client')->get($this->url('admin'))->assertSee('SECRET1')->assertDontSee('Average paid order')->assertDontSee('Add New Product');
        $staff->forceFill(['areas' => ['support']])->save();
        $this->actingAs($staff->fresh(), 'client')->get($this->url('admin'))->assertOk()->assertDontSee('data-admin-search', false);
    }

    /** The product form picks its images from the library. */
    public function test_product_staff_can_pick_and_upload_images_without_the_library(): void
    {
        $this->actingAs($this->staff(['products']), 'client')->getJson($this->url('admin/media'))->assertOk()->assertJsonStructure(['data']);
        $this->get($this->url('admin/media'))->assertForbidden();
        ClientUser::where('email', 'staff@acme.test')->first()->forceFill(['areas' => ['orders']])->save();
        $this->actingAs(ClientUser::where('email', 'staff@acme.test')->first(), 'client')->getJson($this->url('admin/media'))->assertForbidden();
    }

    public function test_the_owner_chooses_the_areas_when_inviting_and_later(): void
    {
        $invite = ['name' => 'Sara', 'email' => 'sara@x.test'];
        $this->asOwner()->post($this->url('admin/staff'), $invite)->assertSessionHasErrors('areas');
        $this->post($this->url('admin/staff'), $invite + ['areas' => ['orders', 'magic']])->assertSessionHasErrors('areas.1');
        $this->post($this->url('admin/staff'), $invite + ['areas' => ['orders', 'customers']])->assertSessionHasNoErrors();
        $sara = ClientUser::where('email', 'sara@x.test')->sole();
        $this->assertSame(['orders', 'customers'], $sara->areas);
        $this->get($this->url('admin/staff'))->assertSee('Orders, Customers');

        $this->put($this->url("admin/staff/{$sara->id}"), ['areas' => ['posts']])->assertSessionHasNoErrors();
        $this->assertSame(['posts'], $sara->fresh()->areas);
        $this->put($this->url("admin/staff/{$sara->id}"), [])->assertSessionHasErrorsIn("staff{$sara->id}", 'areas');
        $this->put($this->url("admin/staff/{$this->owner->id}"), ['areas' => ['posts']])->assertForbidden();
        $this->actingAs($sara->fresh(), 'client')->put($this->url("admin/staff/{$sara->id}"), ['areas' => array_keys(ClientUser::AREAS)])->assertForbidden();
    }
}
