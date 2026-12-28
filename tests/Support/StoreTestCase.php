<?php

namespace Tests\Support;

use App\Models\ClientUser;
use App\Models\Page;
use App\Models\Plan;
use App\Models\StorefrontSection;
use App\Models\Tenant;
use App\Services\TenantProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * A provisioned store ("acme") with its owner, for feature tests. Requests go
 * to the store's own host, through the real tenant middleware.
 */
abstract class StoreTestCase extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected ClientUser $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
        [$this->tenant, $this->owner] = $this->makeStore('acme');
        app()->instance('tenant', $this->tenant);
    }

    /** @return array{0: Tenant, 1: ClientUser} */
    protected function makeStore(string $slug): array
    {
        $plan = Plan::firstOrCreate(['name' => 'Test'], [
            'price' => 10, 'billing_cycle' => 'monthly', 'max_products' => 100, 'custom_domain_allowed' => true, 'features' => [],
        ]);

        return app(TenantProvisioner::class)->provision(ucfirst($slug), $slug, $plan, 'Owner', "owner@{$slug}.test", 'password');
    }

    protected function makeStaff(): ClientUser
    {
        $staff = ClientUser::create(['tenant_id' => $this->tenant->id, 'name' => 'Staff', 'email' => 'staff@acme.test', 'password' => 'password']);
        $staff->assignRole(Role::firstOrCreate(['name' => 'Staff', 'guard_name' => 'client']));

        return $staff;
    }

    protected function url(string $path, string $store = 'acme'): string
    {
        return "http://{$store}.localhost/" . ltrim($path, '/');
    }

    protected function asOwner(): static
    {
        return $this->actingAs($this->owner, 'client');
    }

    /** GET as a shopper: no admin sign-in left over from an earlier request. */
    protected function shop(string $path): TestResponse
    {
        auth('client')->forgetUser();
        $this->flushSession();

        return $this->get($this->url($path));
    }

    protected function section(string $type, array $config = [], array $attrs = []): StorefrontSection
    {
        return StorefrontSection::create($attrs + [
            'section_type' => $type, 'title' => null, 'subtitle' => null,
            'is_enabled' => true, 'sort_order' => 50, 'config' => $config,
        ]);
    }

    protected function cmsPage(array $attrs = []): Page
    {
        return Page::create($attrs + ['title' => 'Lookbook', 'slug' => 'lookbook', 'status' => 'published', 'layout' => 'standard']);
    }

    /** A path the media library would hand out for this store. */
    protected function upload(string $name = 'a.jpg'): string
    {
        return "/storage/uploads/{$this->tenant->id}/library/{$name}";
    }
}
