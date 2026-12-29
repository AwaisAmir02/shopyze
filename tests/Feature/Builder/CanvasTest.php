<?php

namespace Tests\Feature\Builder;

use App\Models\StorefrontSection;
use App\Services\Builder\BlockRegistry;
use App\Services\Builder\BuilderContext;
use App\Services\Builder\DraftManager;
use Tests\Support\StoreTestCase;

/** The builder's screens: the editor page, the canvas and the settings panel. */
class CanvasTest extends StoreTestCase
{
    private function drafts(): DraftManager
    {
        return app(DraftManager::class);
    }

    public function test_editor_opens_for_the_homepage_and_pages(): void
    {
        $page = $this->cmsPage();
        $this->asOwner()->get($this->url('admin/builder/home'))->assertOk()
            ->assertSee('data-add-block="seo_block"', false)->assertSee('data-preset="spacer"', false)->assertSee('Product grid');
        $this->asOwner()->get($this->url("admin/builder/page:{$page->id}"))->assertOk()
            ->assertSee('Lookbook')->assertDontSee('data-add-block="seo_block"', false);

        foreach (['', '/canvas', '/blocks/x'] as $path) {
            $this->actingAs($this->makeStaffOnce(), 'client')->get($this->url("admin/builder/home{$path}"))->assertForbidden();
        }
    }

    private function makeStaffOnce()
    {
        return \App\Models\ClientUser::where('email', 'staff@acme.test')->first() ?? $this->makeStaff();
    }

    public function test_editor_is_linked_from_the_section_lists(): void
    {
        $page = $this->cmsPage();
        $home = $this->url('admin/builder/home');
        $this->asOwner()->get($this->url('admin/appearance/sections'))->assertSee($home, false);
        $this->asOwner()->get($this->url('admin/appearance'))->assertSee($home, false);
        $this->asOwner()->get($this->url("admin/pages/{$page->id}/edit"))->assertSee($this->url("admin/builder/page:{$page->id}"), false);
    }

    public function test_canvas_is_the_storefront_page_with_the_draft(): void
    {
        $home = BuilderContext::fromKey('home');
        $draft = $this->drafts()->open($home);
        [$hero, $carousel] = array_column($draft->blocks, 'uid');
        [$draft, $text] = $this->drafts()->add($home, $draft->revision, 'text_block', $carousel);
        $draft = $this->drafts()->update($home, $draft->revision, $text, ['config' => ['html' => '<div>Only in the draft</div>']]);
        [$draft, $empty] = $this->drafts()->add($home, $draft->revision, 'video');

        $this->asOwner()->get($this->url('admin/builder/home/canvas'))->assertOk()
            ->assertSee('noindex')
            ->assertSeeInOrder([
                // The seeded hero is disabled: shown here, marked hidden.
                "data-builder-block=\"{$hero}\"", 'data-hidden', 'Welcome to Our Store',
                "data-builder-block=\"{$text}\"", 'Only in the draft',
                "data-builder-block=\"{$carousel}\"", 'Classic Sport Sneaker',
                "data-builder-block=\"{$empty}\"", 'data-builder-placeholder',
                'data-builder-end', 'Subscribe',
            ], false);

        $this->shop('/')->assertDontSee('data-builder', false)->assertDontSee('Only in the draft')->assertDontSee('Welcome to Our Store');
    }

    public function test_page_canvas_and_extra_heroes(): void
    {
        $page = $this->cmsPage(['status' => 'draft']);
        foreach (['First hero', 'Second hero'] as $i => $heading) {
            $this->section('hero_slider', ['slides' => [['image_url' => '', 'heading' => $heading, 'subheading' => '', 'cta_text' => '', 'cta_link' => '']]], ['page_id' => $page->id, 'sort_order' => $i]);
        }
        $this->asOwner()->get($this->url("admin/builder/page:{$page->id}/canvas"))->assertOk()
            ->assertSee('Lookbook')->assertSee('First hero')->assertDontSee('Second hero')->assertSee('only its first visible hero')->assertDontSee('Draft preview');
    }

    public function test_canvas_blocks_have_no_running_scripts(): void
    {
        $slide = ['image_url' => '', 'heading' => 'H', 'subheading' => '', 'cta_text' => '', 'cta_link' => ''];
        StorefrontSection::where('section_type', 'hero_slider')->update(['config' => ['slides' => [$slide, $slide]], 'is_enabled' => true]);
        $this->shop('/')->assertSee('setHeroSlide = function', false);
        $this->asOwner()->get($this->url('admin/builder/home/canvas'))->assertSee('hero-dot', false)->assertDontSee('setHeroSlide = function', false);
    }

    public function test_canvas_says_when_the_homepage_falls_back(): void
    {
        StorefrontSection::query()->whereNull('page_id')->update(['is_enabled' => false]);
        $this->asOwner()->get($this->url('admin/builder/home/canvas'))->assertSee('shows its newest products instead');
    }

    public function test_every_block_has_a_settings_panel(): void
    {
        $home = BuilderContext::fromKey('home');
        $registry = app(BlockRegistry::class);
        foreach ($registry->allowedOn(null) as $type => $block) {
            $draft = $this->drafts()->open($home);
            if ($block->pinned()) {
                $uid = $draft->blocks[0]['uid'];
            } else {
                [, $uid] = $this->drafts()->add($home, $draft->revision, $type);
            }
            $response = $this->asOwner()->get($this->url("admin/builder/home/blocks/{$uid}"))->assertOk()->assertSee('data-panel-form', false);
            foreach ($block->fields() as $field) {
                $response->assertSee("data-field=\"config[{$field['name']}]\"", false);
                foreach ($field['fields'] ?? [] as $sub) {
                    $response->assertSee(($sub['type'] === 'repeater' ? 'data-field' : 'name') . "=\"config[{$field['name']}][__i1__][{$sub['name']}]\"", false);
                }
            }
        }
        $this->asOwner()->get($this->url('admin/builder/home/blocks/gone'))->assertNotFound();
    }

    public function test_saves_answer_with_the_block_redrawn(): void
    {
        $draft = $this->drafts()->open(BuilderContext::fromKey('home'));
        $url = $this->url('admin/builder/home/blocks');
        $added = $this->asOwner()->postJson($url, ['revision' => $draft->revision, 'type' => 'divider', 'preset' => 'spacer'])->assertCreated()->json();
        $this->assertStringContainsString('data-divider="space-md"', $added['html']);

        // As the panel sends it: a form post, an emptied field and a repeater row under any index.
        $added = $this->asOwner()->post($url, ['revision' => $added['revision'], 'type' => 'image_gallery'], ['Accept' => 'application/json'])->json();
        $saved = $this->asOwner()->post("{$url}/{$added['uid']}", ['_method' => 'PATCH', 'revision' => $added['revision'], 'title' => 'Shots',
            'config' => ['images' => ['n3' => ['image_url' => 'https://x.test/n3.jpg', 'caption' => '']]]], ['Accept' => 'application/json'])->assertOk()->json();
        $this->assertStringContainsString('https://x.test/n3.jpg', $saved['html']);
        $saved = $this->asOwner()->post("{$url}/{$added['uid']}", ['_method' => 'PATCH', 'revision' => $saved['revision'], 'title' => '', 'config' => ''], ['Accept' => 'application/json'])->assertOk()->json();
        $this->assertStringContainsString('data-builder-placeholder', $saved['html']);
    }
}
