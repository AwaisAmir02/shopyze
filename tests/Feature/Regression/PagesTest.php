<?php

namespace Tests\Feature\Regression;

use App\Models\Page;
use App\Models\StorefrontSection;
use Tests\Support\StoreTestCase;

class PagesTest extends StoreTestCase
{
    public function test_default_pages_are_served(): void
    {
        foreach (['about', 'faq', 'returns', 'privacy', 'terms'] as $slug) {
            $this->shop("/pages/{$slug}")->assertOk()->assertSee('cms-content');
        }
        $this->shop('/pages/nope')->assertNotFound();
    }

    public function test_create_with_content_makes_a_text_block(): void
    {
        $this->asOwner()->post($this->url('admin/pages'), ['title' => 'Size Guide', 'status' => 'published', 'content' => '<div>Measure twice</div>'])
            ->assertSessionHasNoErrors();
        $page = Page::where('slug', 'size-guide')->firstOrFail();
        $this->assertSame(['text_block'], $page->sections->pluck('section_type')->all());
        $this->shop('/pages/size-guide')->assertOk()->assertSee('Measure twice')->assertSee('data-page-layout="standard"', false);
    }

    public function test_create_without_content_has_no_sections(): void
    {
        $this->asOwner()->post($this->url('admin/pages'), ['title' => 'Empty', 'status' => 'draft', 'content' => '<div><br></div>'])->assertSessionHasNoErrors();
        $this->assertSame(0, Page::where('slug', 'empty')->firstOrFail()->sections()->count());
    }

    public function test_create_with_only_an_image(): void
    {
        $this->asOwner()->post($this->url('admin/pages'), ['title' => 'Pic', 'status' => 'published', 'content' => '<div><img src="' . $this->upload() . '"></div>']);
        $this->asOwner()->post($this->url('admin/pages'), ['title' => 'Stripped', 'status' => 'published', 'content' => '<div><img src="https://evil.test/x.jpg"></div>']);
        $this->shop('/pages/pic')->assertSee($this->upload(), false);
        $this->assertSame(0, Page::where('slug', 'stripped')->firstOrFail()->sections()->count());
    }

    public function test_draft_is_404_for_shoppers_and_a_preview_for_the_owner(): void
    {
        $this->cmsPage(['status' => 'draft']);
        $this->shop('/pages/lookbook')->assertNotFound();
        $this->asOwner()->get($this->url('/pages/lookbook'))->assertOk()->assertSee('Draft preview')->assertSee('noindex');
    }

    public function test_slug_rules_and_layout(): void
    {
        $page = $this->cmsPage();
        $this->asOwner()->post($this->url('admin/pages'), ['title' => 'X', 'slug' => 'lookbook', 'status' => 'draft'])->assertSessionHasErrors('slug');
        $this->asOwner()->post($this->url('admin/pages'), ['title' => 'X', 'slug' => 'a--b', 'status' => 'draft'])->assertSessionHasErrors('slug');
        $this->asOwner()->put($this->url("admin/pages/{$page->id}"), ['title' => 'Look', 'slug' => 'look', 'status' => 'published', 'layout' => 'full'])->assertSessionHasNoErrors();
        $this->shop('/pages/look')->assertOk()->assertSee('data-page-layout="full"', false);
    }

    public function test_delete_removes_sections_but_not_system_pages(): void
    {
        $page = $this->cmsPage();
        $section = $this->section('divider', [], ['page_id' => $page->id]);
        $this->asOwner()->delete($this->url("admin/pages/{$page->id}"))->assertRedirect();
        $this->assertNull(StorefrontSection::find($section->id));

        $system = $this->cmsPage(['is_system' => true]);
        $this->asOwner()->delete($this->url("admin/pages/{$system->id}"));
        $this->assertNotNull(Page::find($system->id));
    }

    public function test_status_toggle_and_screens(): void
    {
        $page = $this->cmsPage();
        $this->asOwner()->patch($this->url("admin/pages/{$page->id}/status"), ['status' => 'draft']);
        $this->assertSame('draft', $page->fresh()->status);
        foreach (['admin/pages', 'admin/pages/create', "admin/pages/{$page->id}/edit"] as $path) {
            $this->asOwner()->get($this->url($path))->assertOk();
        }
    }
}
