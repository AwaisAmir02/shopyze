<?php

namespace Tests\Feature\Builder;

use App\Models\BuilderDraft;
use App\Models\StorefrontSection;
use Illuminate\Testing\TestResponse;
use Tests\Support\StoreTestCase;

/** The store's header and footer in the page builder. */
class HeaderFooterTest extends StoreTestCase
{
    private function change(string $context, string $method, string $path, array $data = []): TestResponse
    {
        return $this->asOwner()->json($method, $this->url("admin/builder/{$context}/{$path}"), $data + ['revision' => BuilderDraft::where('context', $context)->value('revision')]);
    }

    /** @return array<string, array> type => block of the draft */
    private function open(string $context): array
    {
        return array_column($this->asOwner()->getJson($this->url("admin/builder/{$context}/draft"))->assertOk()->json('blocks'), null, 'type');
    }

    private function shopPage(string $path = '/'): string
    {
        return preg_replace('/(csrf-token" content|name="_token" value)="[^"]*"/', '', $this->shop($path)->assertOk()->getContent());
    }

    public function test_publishing_the_standard_parts_changes_nothing_and_undo_returns_to_it(): void
    {
        $this->tenant->update(['announcement_bar_enabled' => true, 'announcement_bar_text' => 'Hello there', 'offer_marquee_enabled' => false]);
        $frame = fn () => preg_replace('#<main.*</main>#s', '', strstr($this->shopPage(), '<header'));
        $before = $frame();
        $this->assertStringContainsString('Hello there', $before);
        $header = $this->open('header');
        $this->assertSame(['header_announcement' => true, 'header_main' => true, 'header_menu' => true, 'header_offer' => false], array_map(fn ($b) => $b['is_enabled'], $header));
        $this->assertSame(['footer_main', 'footer_bottom'], array_keys($this->open('footer')));

        // One change and back: published once with rows, once without.
        $this->change('header', 'PATCH', 'blocks/d-header_announcement', ['is_enabled' => 0])->assertOk()->assertJsonPath('has_changes', true);
        $this->assertSame($before, $frame());
        $this->change('header', 'POST', 'publish')->assertOk()->assertJsonPath('has_changes', false)->assertJsonPath('live_changed', false);
        $this->assertSame(4, StorefrontSection::where('region', 'header')->count());
        $this->assertStringNotContainsString('Hello there', $this->shopPage());
        $this->change('header', 'POST', 'undo-publish')->assertOk();
        $this->assertSame(0, StorefrontSection::whereNotNull('region')->count());
        $this->assertSame($before, $frame());
    }

    public function test_parts_can_be_changed_moved_and_joined_by_other_blocks(): void
    {
        $this->open('header');
        $this->change('header', 'PATCH', 'blocks/d-header_main', ['config' => ['search' => 'hide', 'wishlist' => 'hide', 'logo_size' => 'large']])->assertOk()->assertJsonMissing(['name="search"']);
        $this->change('header', 'PATCH', 'blocks/d-header_menu', ['config' => ['badge_text' => 'Open <late>'], 'style' => ['background_color' => '#112233']])->assertOk();
        $uid = $this->change('header', 'POST', 'blocks', ['type' => 'text_block', 'before' => 'd-header_menu'])->assertCreated()->json('uid');
        $this->change('header', 'PATCH', "blocks/{$uid}", ['config' => ['html' => '<div>Free returns</div>']])->assertOk();
        $order = array_column($this->open('header'), 'uid');
        $this->change('header', 'POST', 'reorder', ['order' => [...array_slice($order, 1), $order[0]]])->assertOk();
        $this->change('header', 'POST', 'publish')->assertOk();

        foreach (['/', '/cart', '/pages/about'] as $path) {
            $page = $this->shopPage($path);
            $header = substr($page, 0, strpos($page, '</header>'));
            $this->assertStringNotContainsString('name="search"', $page);
            $this->assertStringNotContainsString('title="Wishlist"', $header);
            $this->assertStringContainsString('Open &lt;late&gt;', $header);
            $this->assertStringContainsString('--block-bg:#112233', $header);
            $this->assertStringContainsString('id="cart-icon-trigger"', $header);
            $this->assertLessThan(strpos($header, 'Open &lt;late&gt;'), strpos($header, 'Free returns'));
        }

        // These are not homepage sections.
        $this->assertStringNotContainsString('Free returns', explode('<main', $this->shopPage())[1]);
        $section = StorefrontSection::where('section_type', 'text_block')->where('region', 'header')->first();
        $this->asOwner()->get($this->url('admin/appearance/sections'))->assertOk()->assertDontSee("data-id=\"{$section->id}\"", false);
        $this->get($this->url("admin/appearance/sections/{$section->id}/edit"))->assertRedirect($this->url("admin/builder/header?block=s{$section->id}"));
        $this->delete($this->url("admin/appearance/sections/{$section->id}"))->assertRedirect();
        $this->assertNotNull($section->fresh());
        $this->postJson($this->url('admin/appearance/sections/reorder'), ['order' => [$section->id]])->assertStatus(422);
        $this->get($this->url('admin/appearance'))->assertOk()->assertSee('You arranged the header')->assertDontSee('You arranged the footer');
    }

    public function test_the_footer(): void
    {
        $this->tenant->update(['about_text' => 'Old about', 'facebook_url' => 'https://facebook.com/x']);
        $this->open('footer');
        $this->change('footer', 'PATCH', 'blocks/d-footer_main', ['config' => ['about' => 'New about', 'social' => 'hide']])->assertOk();
        $this->change('footer', 'PATCH', 'blocks/d-footer_bottom', ['config' => ['copyright' => 'Acme Ltd', 'payment_icons' => 'hide']])->assertOk();
        $this->change('footer', 'POST', 'blocks', ['type' => 'columns', 'before' => 'd-footer_bottom'])->assertCreated();
        $this->change('footer', 'POST', 'publish')->assertOk();
        $footer = explode('<footer', $this->shopPage())[1];
        foreach (['New about', '&copy; Acme Ltd.', 'First column', 'Powered by'] as $text) {
            $this->assertStringContainsString($text, $footer);
        }
        foreach (['Old about', 'facebook.com/x', 'JazzCash'] as $text) {
            $this->assertStringNotContainsString($text, $footer);
        }
    }

    public function test_what_a_header_cannot_do(): void
    {
        $this->open('header');
        $this->open('home');
        $this->change('header', 'PATCH', 'blocks/d-header_main', ['is_enabled' => 0])->assertStatus(422);
        $this->change('header', 'DELETE', 'blocks/d-header_main')->assertStatus(422);
        $this->change('header', 'POST', 'blocks/d-header_menu/duplicate')->assertStatus(422);
        $this->change('header', 'POST', 'blocks', ['type' => 'header_menu'])->assertStatus(422);
        foreach (['hero_slider', 'product_carousel', 'footer_main'] as $type) {
            $this->change('header', 'POST', 'blocks', ['type' => $type])->assertStatus(422);
        }
        $this->change('home', 'POST', 'blocks', ['type' => 'header_menu'])->assertStatus(422);
        $this->change('header', 'PATCH', 'blocks/d-header_main', ['config' => ['search' => 'maybe']])->assertStatus(422);

        $this->get($this->url('admin/builder/header'))->assertOk()->assertSee('data-add-block="columns"', false)->assertSee('data-add-block="header_menu"', false)->assertDontSee('data-add-block="hero_slider"', false);
        $this->get($this->url('admin/builder/home'))->assertOk()->assertDontSee('data-add-block="header_menu"', false)->assertSee($this->url('admin/builder/footer'), false);
        $this->get($this->url('admin/builder/header/blocks/d-header_main'))->assertOk()->assertSee('config[logo_size]', false)->assertDontSee('data-block-action="delete"', false)->assertDontSee('data-block-action="toggle"', false);
        $this->get($this->url('admin/builder/header/canvas'))->assertOk()->assertSeeInOrder(['<header', 'data-builder-block="d-header_announcement"', 'data-builder-block="d-header_main"', 'data-builder-end', '</header>'], false);
        $this->get($this->url('admin/builder/footer/canvas'))->assertOk()->assertSeeInOrder(['<footer', 'data-builder-block="d-footer_main"', 'data-builder-end', '</footer>'], false);
        $this->actingAs($this->makeStaff(), 'client')->get($this->url('admin/builder/header'))->assertForbidden();
    }
}
