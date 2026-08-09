<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tenant;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;

class DemoStorefrontSeeder extends Seeder
{
    /**
     * Additively enrich the demo tenant with storefront-redesign content
     * (categories, products, appearance settings). Safe to re-run.
     */
    public function run(): void
    {
        $tenant = Tenant::where('slug', 'demo')->first();

        if (!$tenant) {
            $this->command?->warn('Demo tenant not found, skipping DemoStorefrontSeeder.');
            return;
        }

        app()->instance('tenant', $tenant);

        // Appearance / storefront settings
        $tenant->update([
            'promo_text' => 'Free Delivery on Orders Over Rs. 2000 — Shop the New Collection Today!',
            'banner_images' => [
                'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=1600&auto=format&fit=crop&q=80',
                'https://images.unsplash.com/photo-1472851294608-062f824d29cc?w=1600&auto=format&fit=crop&q=80',
                'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=1600&auto=format&fit=crop&q=80',
            ],
            'about_text' => 'Demo Apparel brings you premium fashion and electronics, curated for quality and style — trusted by shoppers nationwide.',
            'facebook_url' => 'https://facebook.com/demoapparel',
            'instagram_url' => 'https://instagram.com/demoapparel',
            'whatsapp_url' => 'https://wa.me/923001234567',
            'contact_phone' => '+92 300 1234567',
            'contact_email' => 'support@demo.localhost',
            'trust_badge_1' => 'Fast Delivery',
            'trust_badge_2' => 'Genuine Products',
            'trust_badge_3' => 'Secure Payment',
            'trust_badge_4' => '24/7 Support',
        ]);

        // Category images for existing categories
        $categoryImages = [
            'Electronics' => 'https://images.unsplash.com/photo-1498049794561-7780e7231661?w=200&auto=format&fit=crop&q=80',
            'Apparel' => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?w=200&auto=format&fit=crop&q=80',
            "Men's Clothing" => 'https://images.unsplash.com/photo-1488161628813-04466f872be2?w=200&auto=format&fit=crop&q=80',
        ];

        foreach ($categoryImages as $name => $url) {
            Category::where('name', $name)->update(['image_path' => $url]);
        }

        // Additional top-level categories for a fuller nav / quick-icons row
        $homeLiving = Category::firstOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'Home & Living'],
            ['image_path' => 'https://images.unsplash.com/photo-1484101403633-562f891dc89a?w=200&auto=format&fit=crop&q=80']
        );

        $sports = Category::firstOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'Sports & Outdoors'],
            ['image_path' => 'https://images.unsplash.com/photo-1517649763962-0c623066013b?w=200&auto=format&fit=crop&q=80']
        );

        $beauty = Category::firstOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'Beauty & Personal Care'],
            ['image_path' => 'https://images.unsplash.com/photo-1522335789203-aabd1fc54bc9?w=200&auto=format&fit=crop&q=80']
        );

        $electronics = Category::where('name', 'Electronics')->first();
        $mensApparel = Category::where('name', "Men's Clothing")->first();

        // Mark existing products featured / on sale so Flash Deals has real data
        Product::where('slug', 'premium-wireless-headphones')->update([
            'is_featured' => true,
            'compare_at_price' => 150.00,
        ]);
        Product::where('slug', 'classic-blue-denim-jacket')->update([
            'is_featured' => true,
        ]);

        // Additional demo products across the new categories
        $products = [
            [
                'category_id' => $electronics?->id,
                'name' => 'Smart Fitness Watch',
                'slug' => 'smart-fitness-watch',
                'description' => 'Track your workouts, heart rate, and sleep with this sleek smart fitness watch.',
                'price' => 65.00,
                'compare_at_price' => 89.00,
                'sku' => 'SFW-BLK-01',
                'stock_qty' => 40,
                'is_featured' => true,
                'image' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=600&auto=format&fit=crop&q=60',
            ],
            [
                'category_id' => $electronics?->id,
                'name' => 'Portable Bluetooth Speaker',
                'slug' => 'portable-bluetooth-speaker',
                'description' => 'Compact speaker with deep bass and 12-hour battery life, perfect for outdoor use.',
                'price' => 38.00,
                'sku' => 'PBS-RED-01',
                'stock_qty' => 60,
                'is_featured' => true,
                'image' => 'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?w=600&auto=format&fit=crop&q=60',
            ],
            [
                'category_id' => $mensApparel?->id,
                'name' => 'Slim Fit Chino Trousers',
                'slug' => 'slim-fit-chino-trousers',
                'description' => 'Comfortable stretch-cotton chinos with a modern slim fit, perfect for everyday wear.',
                'price' => 32.00,
                'sku' => 'CHN-KHK-01',
                'stock_qty' => 70,
                'is_featured' => false,
                'image' => 'https://images.unsplash.com/photo-1473966968600-fa801b869a1a?w=600&auto=format&fit=crop&q=60',
            ],
            [
                'category_id' => $homeLiving->id,
                'name' => 'Ceramic Pour-Over Coffee Set',
                'slug' => 'ceramic-pour-over-coffee-set',
                'description' => 'Minimalist ceramic dripper and mug set for the perfect morning brew.',
                'price' => 28.00,
                'compare_at_price' => 36.00,
                'sku' => 'CPC-WHT-01',
                'stock_qty' => 35,
                'is_featured' => false,
                'image' => 'https://images.unsplash.com/photo-1517701604599-bb29b565090c?w=600&auto=format&fit=crop&q=60',
            ],
            [
                'category_id' => $sports->id,
                'name' => 'Yoga Mat with Carry Strap',
                'slug' => 'yoga-mat-with-carry-strap',
                'description' => 'Non-slip, extra-thick yoga mat with a lightweight carry strap for on-the-go workouts.',
                'price' => 22.00,
                'sku' => 'YGM-PRP-01',
                'stock_qty' => 90,
                'is_featured' => false,
                'image' => 'https://images.unsplash.com/photo-1601925260368-ae2f83cf8b7f?w=600&auto=format&fit=crop&q=60',
            ],
            [
                'category_id' => $beauty->id,
                'name' => 'Natural Skincare Gift Set',
                'slug' => 'natural-skincare-gift-set',
                'description' => 'A curated set of natural cleansers and moisturizers for a radiant daily routine.',
                'price' => 45.00,
                'compare_at_price' => 60.00,
                'sku' => 'NSG-SET-01',
                'stock_qty' => 25,
                'is_featured' => false,
                'image' => 'https://images.unsplash.com/photo-1556228720-195a672e8a03?w=600&auto=format&fit=crop&q=60',
            ],
        ];

        foreach ($products as $p) {
            $image = $p['image'];
            unset($p['image']);

            $product = Product::firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $p['slug']],
                array_merge($p, ['status' => 'active'])
            );

            if ($product->images()->count() === 0) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'path' => $image,
                    'sort_order' => 1,
                ]);
            }
        }

        // Give the fitness watch a couple of variants for the "Select Options" card path
        $watch = Product::where('slug', 'smart-fitness-watch')->first();
        if ($watch && $watch->variants()->count() === 0) {
            ProductVariant::create(['product_id' => $watch->id, 'name' => 'Color', 'value' => 'Black', 'price_adjustment' => 0, 'stock_qty' => 20]);
            ProductVariant::create(['product_id' => $watch->id, 'name' => 'Color', 'value' => 'Silver', 'price_adjustment' => 5, 'stock_qty' => 20]);
        }
    }
}
