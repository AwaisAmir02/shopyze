<?php

namespace App\Support;

use App\Models\AbandonedCheckout;
use App\Models\Page;
use App\Models\StorefrontSection;
use App\Models\Tenant;

/**
 * The starter pages every store gets: About, FAQ, Returns, Privacy, Terms at
 * the same /pages/{slug} URLs the old hardcoded pages used. Each becomes a
 * real, editable Page with one text_block section holding the default copy,
 * with the store's name and details filled in at the time it is created.
 *
 * Used by TenantProvisioner (new stores), the database seeders, and
 * `php artisan pages:seed-defaults` (backfill for existing stores).
 * Idempotent: a slug the store already has is left untouched.
 */
class DefaultPages
{
    public const SLUGS = ['about', 'faq', 'returns', 'privacy', 'terms'];

    /** Create any missing default pages for $tenant; returns how many were created. */
    public static function seed(Tenant $tenant): int
    {
        $existing = Page::withoutGlobalScopes()->where('tenant_id', $tenant->id)->pluck('slug')->all();
        $created = 0;

        foreach (self::definitions($tenant) as $def) {
            if (in_array($def['slug'], $existing, true)) {
                continue;
            }

            $page = Page::create([
                'tenant_id' => $tenant->id,
                'title' => $def['title'],
                'slug' => $def['slug'],
                'status' => Page::STATUS_PUBLISHED,
                'meta_title' => null,
                'meta_description' => $def['meta_description'],
                'is_system' => false,
            ]);

            StorefrontSection::create([
                'tenant_id' => $tenant->id,
                'page_id' => $page->id,
                'section_type' => 'text_block',
                'title' => null,
                'subtitle' => null,
                'is_enabled' => true,
                'sort_order' => 0,
                'config' => ['html' => RichText::sanitize($def['html'])],
            ]);

            $created++;
        }

        return $created;
    }

    /** @return list<array{slug: string, title: string, meta_description: string, html: string}> */
    public static function definitions(Tenant $tenant): array
    {
        $name = e($tenant->name);
        $link = fn (string $route, string $text, array $params = []) =>
            '<a href="' . e(route($route, $params, false)) . '">' . e($text) . '</a>';
        $returns = $link('storefront.page', 'Returns & Refunds Policy', ['page' => 'returns']);

        $about = '<div>Welcome to <strong>' . $name . '</strong>'
            . ($tenant->tagline ? ' — ' . e($tenant->tagline) : '') . '.</div>'
            . ($tenant->subheadline ? '<div>' . e($tenant->subheadline) . '</div>' : '')
            . '<div>We hand-pick every product in our catalogue and are here to help before and after you buy.</div>';

        $faq = '<h1>How do I track my order?</h1>'
            . '<div>' . $link('storefront.login', 'Sign in') . ' to your account to see every order and its status. '
            . 'Checked out as a guest? Use ' . $link('storefront.password.request', 'Forgot your password?')
            . ' with the email you ordered with to set a password and access your history.</div>'
            . '<h1>How long does delivery take?</h1>'
            . '<div>Delivery times depend on the shipping method chosen at checkout; the estimate is shown next to each option.</div>'
            . '<h1>Can I return an item?</h1>'
            . '<div>Yes. See our ' . $returns . '.</div>';

        $returnsHtml = '<div>If you are not happy with your purchase, contact us within <strong>14 days</strong> of delivery to arrange a return.</div>'
            . '<ul><li>Items should be unused and in their original packaging.</li>'
            . '<li>Please include your order number when you contact us.</li>'
            . '<li>Once we receive and check the item, your refund is issued to the original payment method.</li></ul>'
            . '<div>Faulty or incorrect items are always replaced or refunded at no cost to you.</div>';

        $privacy = '<div>' . $name . ' uses the details you provide (name, email, delivery address) only to process and deliver your orders, provide customer support and, if you subscribe, send our newsletter. If you give your email at checkout and leave without ordering, we may send you a reminder of your bag; we forget that bag after ' . AbandonedCheckout::KEEP_DAYS . ' days. We may also email our customers news and offers; every such email has a link to unsubscribe.</div>'
            . '<div>We never sell your personal information. Payment and account data are handled securely, and we use essential cookies only to keep your cart and sign-in working.</div>'
            . '<div>You can ask us to access, correct or delete your information at any time.</div>';

        $terms = '<div>By placing an order with ' . $name . ' you agree to these terms.</div>'
            . '<ul><li>Prices and availability can change without notice; your order is confirmed at checkout.</li>'
            . '<li>We may cancel an order if an item turns out to be unavailable, in which case you are fully refunded.</li>'
            . '<li>Returns are handled under our ' . $returns . '.</li></ul>';

        return [
            ['slug' => 'about', 'title' => 'About Us', 'html' => $about,
                'meta_description' => "About {$tenant->name}: who we are and how we can help."],
            ['slug' => 'faq', 'title' => 'Frequently Asked Questions', 'html' => $faq,
                'meta_description' => "Answers to common questions about ordering, delivery and returns at {$tenant->name}."],
            ['slug' => 'returns', 'title' => 'Returns & Refunds Policy', 'html' => $returnsHtml,
                'meta_description' => "How to return an item to {$tenant->name} and how refunds work."],
            ['slug' => 'privacy', 'title' => 'Privacy Policy', 'html' => $privacy,
                'meta_description' => "How {$tenant->name} collects, uses and protects your personal information."],
            ['slug' => 'terms', 'title' => 'Terms & Conditions', 'html' => $terms,
                'meta_description' => "The terms that apply when you shop with {$tenant->name}."],
        ];
    }
}
