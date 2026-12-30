<?php

namespace App\Services;

use App\Services\Domains\StoreAddress;
use App\Support\DefaultNavigation;
use App\Support\DefaultPages;
use App\Mail\Tenants\StoreProvisioned;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\ClientUser;
use App\Models\Domain;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ShippingMethod;
use App\Models\StorefrontSection;
use App\Models\Subscription;
use App\Models\TaxSetting;
use App\Models\Tenant;
use App\Support\TenantUrl;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;

/**
 * The ONE way a tenant store is created, used by both the super-admin
 * "Create tenant" form and the public self-signup. Previously each had its
 * own copy and they drifted: admin-created stores got no categories,
 * products, shipping or tax, so their owner couldn't even add a product.
 */
class TenantProvisioner
{
    /** The examples of a new store that its owner is meant to change (App\Support\SetupGuide). */
    public const EXAMPLE_PRODUCT = ['name' => 'Classic Sport Sneaker', 'sku' => 'SNEAKER-001'];

    public const EXAMPLE_SHIPPING = ['name' => 'Standard Shipping', 'cost' => 4.99];

    public const EXAMPLE_LOOK = [
        'logo_path' => 'https://images.unsplash.com/photo-1472851294608-062f824d29cc?w=300&auto=format&fit=crop&q=60',
        'banner_path' => 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=1600&auto=format&fit=crop&q=80',
        'accent_color' => '#4f46e5',
        'tagline' => 'Premium E-Commerce Store',
    ];

    /**
     * Create the tenant, its subdomain, subscription, owner account and the
     * default catalogue/settings, then email the owner their login link.
     *
     * @param  string|null  $slug  Null makes one from the store's name.
     * @param  int|null  $trialDays  Start with a free trial this long
     *                               (self-signup), or null for a normal month
     *                               (stores the super admin creates).
     * @param  Organization|null  $organization  The owner's other stores. This one joins them and gets the
     *                               discount for extra stores for as long as it stays there.
     * @return array{0: Tenant, 1: ClientUser}
     *
     * @throws \App\Exceptions\CentralDomainNotConfigured when CENTRAL_DOMAIN is not configured (nothing is created).
     */
    public function provision(
        string $storeName,
        ?string $slug,
        Plan $plan,
        string $ownerName,
        string $ownerEmail,
        string $ownerPassword,
        ?int $trialDays = null,
        ?Organization $organization = null,
    ): array {
        $centralDomain = TenantUrl::requireCentralDomain();
        if ($slug === null) {
            // Two stores of the same name at the same moment: the second one tries the next address.
            return retry(3, fn () => $this->provision($storeName, StoreAddress::suggest($storeName), $plan, $ownerName, $ownerEmail, $ownerPassword, $trialDays, $organization),
                // Somebody new whose email is there by now clicked twice; the owner of an organization is always there.
                when: fn ($e) => $e instanceof UniqueConstraintViolationException && ($organization || ClientUser::withoutGlobalScopes()->where('email', $ownerEmail)->doesntExist()));
        }
        $slug = strtolower($slug);

        // Model events (BelongsToTenant) fill tenant_id from the bound tenant;
        // remember any existing binding so this request isn't left pointing
        // at the new store afterwards.
        $previousTenant = app()->bound('tenant') ? app('tenant') : null;

        try {
            [$tenant, $owner] = DB::transaction(function () use (
                $storeName, $slug, $plan, $ownerName, $ownerEmail, $ownerPassword, $trialDays, $organization, $centralDomain
            ) {
                $tenant = Tenant::create([
                    'name' => $storeName,
                    'slug' => $slug,
                    'status' => 'active',
                    'plan_id' => $plan->id,
                    'organization_id' => $organization?->id,
                    'owner_name' => $ownerName,
                    'owner_email' => $ownerEmail,
                    ...self::EXAMPLE_LOOK,
                    'subheadline' => 'Welcome to our online store. Browse our curated products.',
                ]);

                Domain::create([
                    'tenant_id' => $tenant->id,
                    'domain' => $slug . '.' . $centralDomain,
                    'type' => 'subdomain',
                    'is_primary' => true,
                    'verified_at' => now(),
                ]);

                Subscription::create([
                    'tenant_id' => $tenant->id,
                    'plan_id' => $plan->id,
                    'status' => 'active',
                    'is_trial' => $trialDays !== null,
                    'discount_percent' => $organization ? PlatformSetting::extraStoreDiscount() : 0,
                    'starts_at' => now(),
                    'ends_at' => $trialDays !== null ? now()->addDays($trialDays) : now()->addMonth(),
                ]);

                app()->instance('tenant', $tenant);

                $owner = ClientUser::create([
                    'tenant_id' => $tenant->id,
                    'name' => $ownerName,
                    'email' => $ownerEmail,
                    'password' => $ownerPassword, // hashed by the model cast
                ]);
                $owner->assignRole(Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'client']));

                $this->seedStarterStore($tenant);

                return [$tenant, $owner];
            });
        } finally {
            if ($previousTenant) {
                app()->instance('tenant', $previousTenant);
            } else {
                app()->forgetInstance('tenant');
            }
        }

        ActivityLog::log('tenant.provisioned', "Provisioned store \"{$tenant->name}\" ({$tenant->slug})", $tenant);

        Mail::to($owner->email)->send(new StoreProvisioned($tenant, $owner, TenantUrl::adminLogin($tenant)));

        return [$tenant, $owner];
    }

    /**
     * Starter data so a brand-new store has a working storefront and checkout
     * out of the box: a category tree, one product, a shipping method, a tax
     * rule and the default homepage sections.
     */
    private function seedStarterStore(Tenant $tenant): void
    {
        $apparel = Category::create([
            'tenant_id' => $tenant->id,
            'name' => 'Fashion & Apparel',
        ]);

        $shoes = Category::create([
            'tenant_id' => $tenant->id,
            'name' => 'Shoes & Sneakers',
            'parent_id' => $apparel->id,
        ]);

        $product = Product::create([
            'tenant_id' => $tenant->id,
            'category_id' => $shoes->id,
            'name' => self::EXAMPLE_PRODUCT['name'],
            'slug' => 'classic-sport-sneaker',
            'description' => 'A comfortable everyday sneaker featuring breathable fabric and soft sole, suitable for sport or casual outfits.',
            'price' => 59.99,
            'sku' => self::EXAMPLE_PRODUCT['sku'],
            'stock_qty' => 30,
            'status' => 'active',
        ]);

        ProductImage::create([
            'product_id' => $product->id,
            'path' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=600&auto=format&fit=crop&q=60',
            'sort_order' => 1,
        ]);

        ShippingMethod::create([
            'tenant_id' => $tenant->id,
            ...self::EXAMPLE_SHIPPING,
            'estimated_days' => '3-5 days',
        ]);

        TaxSetting::create([
            'tenant_id' => $tenant->id,
            'name' => TaxSetting::STARTER,
            'country_code' => 'US',
            'rate_percentage' => 8.25,
            'is_active' => true,
        ]);

        StorefrontSection::seedDefaultsForCurrentTenant();

        DefaultPages::seed($tenant);

        // After the starter categories exist, so the menu includes them.
        DefaultNavigation::seed($tenant);
    }
}
