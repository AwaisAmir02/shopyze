<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\Domain;
use App\Models\Admin;
use App\Models\ClientUser;
use App\Models\Customer;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductImage;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;
use App\Models\Coupon;
use App\Models\SupportTicket;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // A second run used to add the plans again and then stop halfway.
        if (Tenant::where('slug', 'demo')->exists()) {
            $this->command?->info('The demo data is already there; nothing was added.');

            return;
        }

        DB::transaction(fn () => $this->seed());
    }

    private function seed(): void
    {
        // 1. Create Plans
        $basicPlan = Plan::firstOrCreate(['name' => 'Basic Plan'], [
            'price' => 10.00,
            'billing_cycle' => 'monthly',
            'max_products' => 15,
            'custom_domain_allowed' => false,
            'features' => ['Up to 15 Products', 'Standard Storefront', 'Email Support'],
        ]);

        $proPlan = Plan::firstOrCreate(['name' => 'Pro Plan'], [
            'price' => 29.00,
            'billing_cycle' => 'monthly',
            'max_products' => 150,
            'custom_domain_allowed' => true,
            'features' => ['Up to 150 Products', 'Custom Domain Integration', 'Priority Support', 'Advanced Analytics'],
        ]);

        $enterprisePlan = Plan::firstOrCreate(['name' => 'Enterprise Plan'], [
            'price' => 99.00,
            'billing_cycle' => 'monthly',
            'max_products' => 1000,
            'custom_domain_allowed' => true,
            'features' => ['Up to 1000 Products', 'Custom Domain Integration', '24/7 Dedicated Phone Support', 'Unlimited Invoices'],
        ]);

        // 2. Create Super Admin
        Admin::create([
            'name' => 'Super Admin',
            'email' => 'admin@shopyze.test',
            'password' => Hash::make('password'),
        ]);

        // 3. Create Tenant (Store)
        $tenant = Tenant::create([
            'name' => 'Demo Apparel',
            'slug' => 'demo',
            'status' => 'active',
            'plan_id' => $proPlan->id,
            'owner_name' => 'John Doe',
            'owner_email' => 'owner@demo.localhost',
        ]);

        // 4. Create Domain for Tenant
        Domain::create([
            'tenant_id' => $tenant->id,
            'domain' => 'demo.localhost',
            'type' => 'subdomain',
            'is_primary' => true,
            'verified_at' => now(),
        ]);

        // 5. Create Subscription
        $subscription = Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $proPlan->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);

        // Create Invoice for Subscription
        SubscriptionInvoice::create([
            'subscription_id' => $subscription->id,
            'amount' => 29.00,
            'gateway' => 'stripe',
            'transaction_id' => 'ch_mock_' . uniqid(),
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        // Temporarily bind tenant to container so tenant-owned logic works
        app()->instance('tenant', $tenant);

        \App\Support\DefaultPages::seed($tenant);

        // 6. Create Spatie Roles within client guard
        $ownerRole = Role::create([
            'name' => 'Owner',
            'guard_name' => 'client',
        ]);
        $staffRole = Role::create([
            'name' => 'Staff',
            'guard_name' => 'client',
        ]);

        // 7. Create Client Users
        $clientUser = ClientUser::create([
            'tenant_id' => $tenant->id,
            'name' => 'John Doe',
            'email' => 'owner@demo.localhost',
            'password' => Hash::make('password'),
        ]);
        $clientUser->assignRole($ownerRole);

        $staffUser = ClientUser::create([
            'tenant_id' => $tenant->id,
            'name' => 'Staff Jane',
            'email' => 'staff@demo.localhost',
            'password' => Hash::make('password'),
        ]);
        $staffUser->assignRole($staffRole);

        // 8. Create Customers
        $customer = Customer::create([
            'tenant_id' => $tenant->id,
            'name' => 'Shopper Joe',
            'email' => 'customer@demo.localhost',
            'password' => Hash::make('password'),
            'phone' => '+923001234567',
        ]);

        // 9. Categories
        $electronics = Category::create([
            'tenant_id' => $tenant->id,
            'name' => 'Electronics',
        ]);

        $apparel = Category::create([
            'tenant_id' => $tenant->id,
            'name' => 'Apparel',
        ]);

        $mensApparel = Category::create([
            'tenant_id' => $tenant->id,
            'name' => "Men's Clothing",
            'parent_id' => $apparel->id,
        ]);

        // 10. Products & Images & Variants
        $product1 = Product::create([
            'tenant_id' => $tenant->id,
            'category_id' => $mensApparel->id,
            'name' => 'Classic Blue Denim Jacket',
            'slug' => 'classic-blue-denim-jacket',
            'description' => 'A premium classic denim jacket featuring high quality fabric and robust stitching, perfect for casual outerwear.',
            'price' => 45.00,
            'sku' => 'DNM-JKT-BLU',
            'stock_qty' => 50,
            'status' => 'active',
        ]);

        ProductImage::create([
            'product_id' => $product1->id,
            'path' => 'https://images.unsplash.com/photo-1576871337632-b9aef4c17ab9?w=600&auto=format&fit=crop&q=60',
            'sort_order' => 1,
        ]);

        // Variants for jacket (e.g., Size)
        ProductVariant::create([
            'product_id' => $product1->id,
            'name' => 'Size',
            'value' => 'Medium',
            'price_adjustment' => 0.00,
            'stock_qty' => 20,
        ]);
        ProductVariant::create([
            'product_id' => $product1->id,
            'name' => 'Size',
            'value' => 'Large',
            'price_adjustment' => 5.00,
            'stock_qty' => 30,
        ]);

        $product2 = Product::create([
            'tenant_id' => $tenant->id,
            'category_id' => $mensApparel->id,
            'name' => 'V-Neck Cotton T-Shirt',
            'slug' => 'v-neck-cotton-t-shirt',
            'description' => '100% combed cotton, soft and breathable everyday basic t-shirt.',
            'price' => 15.00,
            'sku' => 'COT-TSH-WHT',
            'stock_qty' => 100,
            'status' => 'active',
        ]);

        ProductImage::create([
            'product_id' => $product2->id,
            'path' => 'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=600&auto=format&fit=crop&q=60',
            'sort_order' => 1,
        ]);

        // Variants (Color)
        ProductVariant::create([
            'product_id' => $product2->id,
            'name' => 'Color',
            'value' => 'White',
            'price_adjustment' => 0.00,
            'stock_qty' => 60,
        ]);
        ProductVariant::create([
            'product_id' => $product2->id,
            'name' => 'Color',
            'value' => 'Black',
            'price_adjustment' => 2.00,
            'stock_qty' => 40,
        ]);

        $product3 = Product::create([
            'tenant_id' => $tenant->id,
            'category_id' => $electronics->id,
            'name' => 'Premium Wireless Headphones',
            'slug' => 'premium-wireless-headphones',
            'description' => 'Active noise cancelling wireless headphones with 30-hour battery life and studio quality sound.',
            'price' => 120.00,
            'sku' => 'WRL-HDP-BLK',
            'stock_qty' => 15,
            'status' => 'active',
        ]);

        ProductImage::create([
            'product_id' => $product3->id,
            'path' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600&auto=format&fit=crop&q=60',
            'sort_order' => 1,
        ]);

        // 11. Shipping Methods
        ShippingMethod::create([
            'tenant_id' => $tenant->id,
            'name' => 'Standard Delivery',
            'cost' => 150.00,
            'estimated_days' => '3-5 days',
        ]);
        ShippingMethod::create([
            'tenant_id' => $tenant->id,
            'name' => 'Express Delivery',
            'cost' => 300.00,
            'estimated_days' => '1-2 days',
        ]);

        // 12. Tax Settings
        TaxSetting::create([
            'tenant_id' => $tenant->id,
            'name' => 'Sales Tax (GST)',
            'country_code' => 'US',
            'rate_percentage' => 17.00, // 17%
            'is_active' => true,
        ]);

        // 13. Coupons
        Coupon::create([
            'tenant_id' => $tenant->id,
            'code' => 'WELCOME10',
            'discount_type' => 'percentage',
            'value' => 10.00,
            'starts_at' => now(),
            'ends_at' => now()->addYear(),
            'usage_limit' => 100,
            'used_count' => 0,
        ]);

        Coupon::create([
            'tenant_id' => $tenant->id,
            'code' => 'FLAT500',
            'discount_type' => 'fixed',
            'value' => 500.00,
            'starts_at' => now(),
            'ends_at' => now()->addYear(),
            'usage_limit' => 50,
            'used_count' => 0,
        ]);

        // 14. Support Tickets
        SupportTicket::create([
            'tenant_id' => $tenant->id,
            'subject' => 'Delivery delayed',
            'message' => 'Hi, my order #ORD-12345 has not arrived yet. Please check.',
            'status' => 'open',
        ]);

        // Header menu last, once the categories above exist.
        \App\Support\DefaultNavigation::seed($tenant);
    }
}
