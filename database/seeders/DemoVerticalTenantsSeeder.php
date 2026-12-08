<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ClientUser;
use App\Models\Domain;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ShippingMethod;
use App\Models\StorefrontSection;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\TaxSetting;
use App\Models\Tenant;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Seeds two deliberately contrasting, non-fashion-vs-fashion demo tenants
 * to prove Shopyze's storefront theme system is genuinely vertical-agnostic
 * - the exact same Blade components, driven by nothing but each tenant's
 * own colors/copy/categories/products. Not part of the default
 * DatabaseSeeder run (per the prompt: "not necessarily shipped to
 * production"); run explicitly with:
 *
 *   php artisan db:seed --class=DemoVerticalTenantsSeeder
 */
class DemoVerticalTenantsSeeder extends Seeder
{
    public function run(): void
    {
        $plan = Plan::where('name', 'Pro Plan')->first() ?? Plan::first();

        if (!$plan) {
            $this->command?->error('No plan found - run the main DatabaseSeeder first.');
            return;
        }

        $this->seedTenant($plan, $this->footwearProfile());
        $this->seedTenant($plan, $this->autoPartsProfile());
    }

    private function seedTenant(Plan $plan, array $data): Tenant
    {
        $tenant = Tenant::create([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'status' => 'active',
            'plan_id' => $plan->id,
            'owner_name' => $data['owner_name'],
            'owner_email' => $data['owner_email'],
            'primary_color' => $data['color'],
            'accent_color' => $data['color'],
            'button_color' => $data['color'],
            'button_text_color' => '#ffffff',
            'background_color' => $data['background_color'],
            'text_color' => $data['text_color'],
            'announcement_bar_enabled' => true,
            'announcement_bar_text' => $data['announcement_text'],
            'about_text' => $data['about_text'],
            'newsletter_enabled' => true,
        ]);

        Domain::create([
            'tenant_id' => $tenant->id,
            'domain' => $data['slug'] . '.localhost',
            'type' => 'subdomain',
            'is_primary' => true,
            'verified_at' => now(),
        ]);

        $subscription = Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);

        SubscriptionInvoice::create([
            'subscription_id' => $subscription->id,
            'amount' => $plan->price,
            'gateway' => 'stripe',
            'transaction_id' => 'ch_demo_' . uniqid(),
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        app()->instance('tenant', $tenant);

        $ownerRole = Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'client']);
        $owner = ClientUser::create([
            'tenant_id' => $tenant->id,
            'name' => $data['owner_name'],
            'email' => $data['owner_email'],
            'password' => Hash::make('password'),
        ]);
        $owner->assignRole($ownerRole);

        $categories = [];
        foreach ($data['categories'] as $key => $cat) {
            $categories[$key] = Category::create([
                'tenant_id' => $tenant->id,
                'name' => $cat['name'],
                'is_featured_in_nav' => true,
                'nav_badge' => $cat['badge'] ?? null,
            ]);
        }

        $products = [];
        foreach ($data['products'] as $p) {
            $product = Product::create([
                'tenant_id' => $tenant->id,
                'category_id' => $categories[$p['category']]->id,
                'name' => $p['name'],
                'slug' => Str::slug($p['name']),
                'description' => $p['description'],
                'price' => $p['price'],
                'sku' => strtoupper(Str::slug($p['name'], '-')),
                'stock_qty' => $p['stock'],
                'status' => 'active',
                'is_featured' => $p['featured'] ?? false,
            ]);

            ProductImage::create([
                'product_id' => $product->id,
                'path' => $p['image'],
                'sort_order' => 1,
            ]);

            $products[] = $product;
        }

        ShippingMethod::create([
            'tenant_id' => $tenant->id,
            'name' => 'Standard Shipping',
            'cost' => 6.99,
            'estimated_days' => '3-5 days',
        ]);

        TaxSetting::create([
            'tenant_id' => $tenant->id,
            'name' => 'Sales Tax',
            'country_code' => 'US',
            'rate_percentage' => 7.25,
            'is_active' => true,
        ]);

        foreach ($data['testimonials'] as $t) {
            Testimonial::create([
                'tenant_id' => $tenant->id,
                'product_id' => $products[$t['product_index']]->id ?? null,
                'customer_name' => $t['name'],
                'verified' => true,
                'title' => $t['title'] ?? null,
                'body' => $t['body'],
                'rating' => $t['rating'],
            ]);
        }

        StorefrontSection::create([
            'tenant_id' => $tenant->id,
            'section_type' => 'hero_slider',
            'is_enabled' => true,
            'sort_order' => 0,
            'config' => ['slides' => [[
                'image_url' => $data['hero_image'],
                'heading' => $data['hero_heading'],
                'subheading' => $data['hero_subheading'],
                'cta_text' => 'Shop Now',
                'cta_link' => '/',
            ]]],
        ]);

        StorefrontSection::create([
            'tenant_id' => $tenant->id,
            'section_type' => 'category_showcase',
            'title' => 'Shop by Category',
            'is_enabled' => true,
            'sort_order' => 1,
            'config' => ['items' => collect($categories)->map(fn ($cat) => [
                'category_id' => $cat->id,
                'override_label' => null,
                'override_image_url' => null,
            ])->values()->all()],
        ]);

        StorefrontSection::create([
            'tenant_id' => $tenant->id,
            'section_type' => 'product_carousel',
            'title' => $data['featured_title'],
            'is_enabled' => true,
            'sort_order' => 2,
            'config' => ['source' => 'featured', 'limit' => 8],
        ]);

        StorefrontSection::create([
            'tenant_id' => $tenant->id,
            'section_type' => 'tabbed_product_group',
            'title' => 'Browse Our Range',
            'is_enabled' => true,
            'sort_order' => 3,
            'config' => ['tabs' => collect($categories)->map(fn ($cat) => [
                'tab_label' => $cat->name,
                'category_id' => $cat->id,
                'limit' => 8,
            ])->values()->all()],
        ]);

        StorefrontSection::create([
            'tenant_id' => $tenant->id,
            'section_type' => 'testimonials',
            'title' => 'What Customers Say',
            'is_enabled' => true,
            'sort_order' => 4,
            'config' => ['limit' => 6],
        ]);

        \App\Support\DefaultPages::seed($tenant);
        \App\Support\DefaultNavigation::seed($tenant);

        app()->forgetInstance('tenant');

        $this->command?->info("Seeded {$data['name']} - http://{$data['slug']}.localhost (owner: {$data['owner_email']} / password)");

        return $tenant;
    }

    /**
     * Vertical 1: footwear/fashion - the "expected" e-commerce vertical.
     */
    private function footwearProfile(): array
    {
        return [
            'name' => 'Stride Footwear',
            'slug' => 'stride-footwear',
            'owner_name' => 'Alex Carter',
            'owner_email' => 'owner@stridefootwear.localhost',
            'color' => '#ea580c',
            'background_color' => '#ffffff',
            'text_color' => '#1c1917',
            'announcement_text' => 'Free shipping on orders over $75',
            'about_text' => 'Stride Footwear designs running, training, and outdoor shoes built for real mileage.',
            'hero_image' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=1600&auto=format&fit=crop&q=80',
            'hero_heading' => 'Engineered for Every Stride',
            'hero_subheading' => 'Performance footwear for running, training, and the trail.',
            'featured_title' => 'Featured Shoes',
            'categories' => [
                'running' => ['name' => 'Running Shoes', 'badge' => 'NEW'],
                'casual' => ['name' => 'Casual Sneakers'],
                'boots' => ['name' => 'Boots & Outdoor'],
            ],
            'products' => [
                ['name' => 'Velocity Pro Running Shoe', 'category' => 'running', 'price' => 89.99, 'stock' => 40, 'featured' => true, 'description' => 'Lightweight daily trainer with responsive cushioning for road running.', 'image' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=600&auto=format&fit=crop&q=60'],
                ['name' => 'AirFlex Training Shoe', 'category' => 'running', 'price' => 74.99, 'stock' => 35, 'featured' => true, 'description' => 'Breathable cross-trainer built for gym sessions and interval work.', 'image' => 'https://images.unsplash.com/photo-1595950653106-6c9ebd614d3a?w=600&auto=format&fit=crop&q=60'],
                ['name' => 'Street Canvas Sneaker', 'category' => 'casual', 'price' => 54.99, 'stock' => 60, 'description' => 'Everyday low-top canvas sneaker in a classic silhouette.', 'image' => 'https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?w=600&auto=format&fit=crop&q=60'],
                ['name' => 'Trailblazer Hiking Boot', 'category' => 'boots', 'price' => 129.99, 'stock' => 25, 'description' => 'Waterproof hiking boot with reinforced ankle support.', 'image' => 'https://images.unsplash.com/photo-1520639888713-7851133b1ed0?w=600&auto=format&fit=crop&q=60'],
            ],
            'testimonials' => [
                ['name' => 'Priya N.', 'rating' => 5, 'title' => 'Best trainers I\'ve owned', 'body' => 'Ran two half marathons in the Velocity Pro, zero blisters.', 'product_index' => 0],
                ['name' => 'Marcus D.', 'rating' => 4, 'title' => 'Solid everyday shoe', 'body' => 'Comfortable straight out of the box, true to size.', 'product_index' => 2],
            ],
        ];
    }

    /**
     * Vertical 2: automotive parts - deliberately non-fashion, to prove
     * nothing in the section components assumes apparel/retail language.
     */
    private function autoPartsProfile(): array
    {
        return [
            'name' => 'TorquePro Auto Parts',
            'slug' => 'torquepro-parts',
            'owner_name' => 'Sam Reyes',
            'owner_email' => 'owner@torquepro.localhost',
            'color' => '#1d4ed8',
            'background_color' => '#f4f6f9',
            'text_color' => '#0f172a',
            'announcement_text' => 'Same-day dispatch on in-stock parts',
            'about_text' => 'TorquePro supplies genuine and OEM-equivalent parts for engine, brake, and electrical repairs.',
            'hero_image' => 'https://images.unsplash.com/photo-1486262715619-67b85e0b08d3?w=1600&auto=format&fit=crop&q=80',
            'hero_heading' => 'Genuine Parts. Guaranteed Fit.',
            'hero_subheading' => 'Engine, brake, and electrical components sourced from trusted manufacturers.',
            'featured_title' => 'Featured Parts',
            'categories' => [
                'engine' => ['name' => 'Engine Components', 'badge' => null],
                'brakes' => ['name' => 'Brakes & Suspension', 'badge' => 'POPULAR'],
                'electrical' => ['name' => 'Electrical & Lighting'],
            ],
            'products' => [
                ['name' => 'Performance Brake Pad Set', 'category' => 'brakes', 'price' => 64.99, 'stock' => 50, 'featured' => true, 'description' => 'Ceramic compound brake pads for reduced dust and consistent stopping power.', 'image' => 'https://images.unsplash.com/photo-1486262715619-67b85e0b08d3?w=600&auto=format&fit=crop&q=60'],
                ['name' => 'Iridium Spark Plug Kit (4pc)', 'category' => 'engine', 'price' => 39.99, 'stock' => 80, 'featured' => true, 'description' => 'Long-life iridium spark plugs for improved ignition efficiency.', 'image' => 'https://images.unsplash.com/photo-1486312338219-ce68d2c6f44d?w=600&auto=format&fit=crop&q=60'],
                ['name' => 'Heavy-Duty Alternator', 'category' => 'electrical', 'price' => 149.99, 'stock' => 15, 'description' => 'High-output replacement alternator, direct OEM fitment.', 'image' => 'https://images.unsplash.com/photo-1517524008697-84bbe3c3fd98?w=600&auto=format&fit=crop&q=60'],
                ['name' => 'OEM Air Filter', 'category' => 'engine', 'price' => 19.99, 'stock' => 100, 'description' => 'Direct-fit engine air filter for improved airflow and protection.', 'image' => 'https://images.unsplash.com/photo-1486496572940-2bb2341fdbdf?w=600&auto=format&fit=crop&q=60'],
            ],
            'testimonials' => [
                ['name' => 'Diane K.', 'rating' => 5, 'title' => 'Perfect fit', 'body' => 'Alternator bolted straight in, no modification needed.', 'product_index' => 2],
                ['name' => 'Ray O.', 'rating' => 5, 'title' => 'Great value brake pads', 'body' => 'Quiet, low dust, and noticeably better stopping power.', 'product_index' => 0],
            ],
        ];
    }
}
