<?php

namespace App\Support;

use App\Models\BuilderDraft;
use App\Models\ClientUser;
use App\Models\Page;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\StorefrontSection;
use App\Models\TaxSetting;
use App\Models\Tenant;
use App\Services\Orders\OnlinePayments;
use App\Services\TenantProvisioner;
use App\Services\Theme\Theme;
use App\Services\Theme\ThemeRegistry;
use App\Services\Theme\ThemeSales;

/**
 * What the owner of a new store does first: chooses a look when they sign in,
 * and then finds a list of steps on the dashboard. Whether a step is done is
 * not saved anywhere, it is read from the store itself. The examples that
 * every store starts with (TenantProvisioner) don't count.
 */
final class SetupGuide
{
    /** The themes to choose from at first: the first three of these that cost nothing. */
    private const LOOKS = ['classic', 'boutique', 'bold', 'fresh', 'minimal'];

    public function __construct(private ThemeRegistry $themes, private ThemeSales $sales)
    {
    }

    /** Whether somebody who signs in is asked for the look of the store first. */
    public static function asksForLook(Tenant $store, ClientUser $user): bool
    {
        return $store->look_chosen_at === null && $user->isOwner();
    }

    /** @return array<string, Theme> key => theme */
    public function looks(Tenant $store): array
    {
        $free = array_diff_key($this->themes->all(), $this->sales->locked($store));

        return array_slice(array_filter(array_merge(array_flip(self::LOOKS), array_intersect_key($free, array_flip(self::LOOKS))), 'is_object'), 0, 3, true);
    }

    /** The steps for the dashboard, or null when the owner has hidden them or has done them all. @return list<array{title: string, text: string, url: string, done: bool}>|null */
    public function steps(Tenant $store): ?array
    {
        if ($store->setup_hidden_at !== null) {
            return null;
        }
        $steps = [
            ['title' => 'Add your first product', 'text' => 'With its price and photos. You can change or delete the example.', 'url' => route('client.products.create'), 'done' => $this->hasProduct()],
            ['title' => 'Set your delivery and tax', 'text' => 'What delivery costs and how long it takes, and the tax you add. Yours are still an example.', 'url' => route('client.settings.index', 'shipping'), 'done' => $this->hasDelivery()],
            ['title' => 'Make your store look like yours', 'text' => 'Your logo and colors, or another theme.', 'url' => route('client.appearance.edit'), 'done' => $this->hasLook($store)],
            ['title' => 'Write a page', 'text' => 'Tell shoppers who you are: edit “About Us”, or add a page of your own.', 'url' => route('client.pages.index'), 'done' => $this->hasPage()],
            ['title' => 'Take payments online', 'text' => 'Optional: with the keys of your Safepay account. Cash on delivery works already.', 'url' => route('client.settings.index', 'payments'), 'done' => OnlinePayments::isSetUp($store)],
        ];

        return in_array(false, array_column($steps, 'done'), true) ? $steps : null;
    }

    private function hasProduct(): bool
    {
        $example = TenantProvisioner::EXAMPLE_PRODUCT;

        return Product::where(fn ($query) => $query->whereNull('sku')->orWhere('sku', '!=', $example['sku'])->orWhere('name', '!=', $example['name']))->exists();
    }

    /** Saving the taxes takes the example's name away, and saving none takes the example itself away. */
    private function hasDelivery(): bool
    {
        $example = TenantProvisioner::EXAMPLE_SHIPPING;

        return ShippingMethod::where(fn ($query) => $query->where('name', '!=', $example['name'])->orWhere('cost', '!=', $example['cost']))->exists()
            || TaxSetting::where('name', TaxSetting::STARTER)->doesntExist();
    }

    private function hasLook(Tenant $store): bool
    {
        $example = TenantProvisioner::EXAMPLE_LOOK;

        return $store->theme !== config('themes.default') || $store->only(array_keys($example)) !== $example || filled($store->theme_settings)
            || BuilderDraft::where('context', 'home')->whereNotNull('last_published_at')->exists();
    }

    private function hasPage(): bool
    {
        $changed = fn ($query) => $query->whereColumn('updated_at', '>', 'created_at');

        return Page::where(fn ($query) => $query->whereNotIn('slug', DefaultPages::SLUGS)->orWhere($changed))->exists()
            || StorefrontSection::whereNotNull('page_id')->where($changed)->exists()
            || BuilderDraft::where('context', 'like', 'page:%')->whereNotNull('last_published_at')->exists();
    }
}
