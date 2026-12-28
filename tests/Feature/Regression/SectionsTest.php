<?php

namespace Tests\Feature\Regression;

use App\Models\Category;
use App\Models\StorefrontSection;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\StoreTestCase;

/** The section forms: what each type validates and exactly what it stores. */
class SectionsTest extends StoreTestCase
{
    private function submit(array $data)
    {
        return $this->asOwner()->post($this->url('admin/appearance/sections'), $data);
    }

    /** @return array<string, array{0: string, 1: array, 2: array}> type, form fields, stored config */
    public static function forms(): array
    {
        return [
            'hero_slider' => ['hero_slider', [
                'slide_image_url' => ['https://x.test/1.jpg', ''], 'slide_heading' => ['One', 'dropped'], 'slide_subheading' => ['', ''],
                'slide_cta_text' => ['Go', ''], 'slide_cta_link' => ['/cart', ''],
            ], ['slides' => [['image_url' => 'https://x.test/1.jpg', 'heading' => 'One', 'subheading' => null, 'cta_text' => 'Go', 'cta_link' => '/cart']]]],
            'product_carousel' => ['product_carousel', ['carousel_source' => 'featured', 'carousel_limit' => '4'],
                ['source' => 'featured', 'category_id' => null, 'limit' => 4]],
            'product_carousel defaults' => ['product_carousel', [], ['source' => 'new_arrivals', 'category_id' => null, 'limit' => 8]],
            'category_showcase' => ['category_showcase', [
                'showcase_category_id' => ['1', ''], 'showcase_override_label' => ['Lbl', 'x'], 'showcase_override_image_url' => ['', ''],
            ], ['items' => [['category_id' => 1, 'override_label' => 'Lbl', 'override_image_url' => null]]]],
            'tabbed_product_group' => ['tabbed_product_group', ['tab_label' => ['A', ''], 'tab_category_id' => ['1', '2'], 'tab_limit' => ['3', '4']],
                ['tabs' => [['tab_label' => 'A', 'category_id' => 1, 'limit' => 3]]]],
            'testimonials' => ['testimonials', ['testimonials_limit' => '3'], ['limit' => 3]],
            'image_gallery' => ['image_gallery', ['gallery_image_url' => ['https://x.test/1.jpg', ''], 'gallery_caption' => ['', 'no']],
                ['images' => [['image_url' => 'https://x.test/1.jpg', 'caption' => null]]]],
            'text_block' => ['text_block', ['text_block_html' => '<h1>Hi</h1><script>x</script><div onclick="x">t</div>'], ['html' => '<h2>Hi</h2><div>t</div>']],
            'image_text' => ['image_text', [
                'image_text_image' => 'https://x.test/1.jpg', 'image_text_alt' => ' alt ', 'image_text_html' => '<div>t</div>',
                'image_text_button_label' => 'Go', 'image_text_button_url' => '/cart', 'image_text_position' => 'right',
            ], ['image_url' => 'https://x.test/1.jpg', 'alt' => 'alt', 'html' => '<div>t</div>', 'button_label' => 'Go', 'button_url' => '/cart', 'image_position' => 'right']],
            'video' => ['video', ['video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'video_caption' => 'Cap'],
                ['provider' => 'youtube', 'id' => 'dQw4w9WgXcQ', 'hash' => null, 'url' => 'https://youtu.be/dQw4w9WgXcQ', 'caption' => 'Cap']],
            'divider' => ['divider', ['divider_style' => 'space', 'divider_size' => 'lg'], ['style' => 'space', 'size' => 'lg']],
            'seo_block' => ['seo_block', [], []],
        ];
    }

    #[DataProvider('forms')]
    public function test_form_stores_config(string $type, array $fields, array $expected): void
    {
        $this->submit(['section_type' => $type, 'title' => 'T', 'subtitle' => 'S', 'is_enabled' => '1'] + $fields)
            ->assertSessionHasNoErrors()->assertRedirect($this->url('admin/appearance/sections'));

        $section = StorefrontSection::latest('id')->first();
        $this->assertSame([$type, 'T', 'S', true], [$section->section_type, $section->title, $section->subtitle, $section->is_enabled]);
        $this->assertEquals($expected, $section->config);

        // The same fields through the edit form store the same thing, in place.
        $this->asOwner()->put($this->url("admin/appearance/sections/{$section->id}"), ['section_type' => $type, 'title' => 'T2', 'is_enabled' => '0'] + $fields)
            ->assertSessionHasNoErrors();
        $section->refresh();
        $this->assertSame(['T2', false], [$section->title, $section->is_enabled]);
        $this->assertEquals($expected, $section->config);
    }

    /** @return array<string, array{0: array, 1: list<string>}> */
    public static function rejected(): array
    {
        return [
            'unknown type' => [['section_type' => 'nope'], ['section_type']],
            'image_text empty' => [['section_type' => 'image_text'], ['image_text_image', 'image_text_position']],
            'image_text bad image' => [['section_type' => 'image_text', 'image_text_image' => 'javascript:x', 'image_text_position' => 'left'], ['image_text_image']],
            'image_text other store upload' => [['section_type' => 'image_text', 'image_text_image' => '/storage/uploads/999/a.jpg', 'image_text_position' => 'left'], ['image_text_image']],
            'image_text button' => [['section_type' => 'image_text', 'image_text_image' => 'https://x.test/a.jpg', 'image_text_position' => 'left',
                'image_text_button_label' => 'Go', 'image_text_button_url' => 'javascript:alert(1)'], ['image_text_button_url']],
            'image_text label only' => [['section_type' => 'image_text', 'image_text_image' => 'https://x.test/a.jpg', 'image_text_position' => 'left',
                'image_text_button_label' => 'Go'], ['image_text_button_url']],
            'hero image' => [['section_type' => 'hero_slider', 'slide_image_url' => ['https://x.test/a.jpg', "x');background:url('//evil"]], ['slide_image_url.1']],
            'hero other store upload' => [['section_type' => 'hero_slider', 'slide_image_url' => ['/storage/uploads/999/a.jpg']], ['slide_image_url.0']],
            'hero link' => [['section_type' => 'hero_slider', 'slide_image_url' => ['https://x.test/a.jpg'], 'slide_cta_link' => ['javascript:alert(1)']], ['slide_cta_link.0']],
            'gallery image' => [['section_type' => 'image_gallery', 'gallery_image_url' => ['data:text/html,x']], ['gallery_image_url.0']],
            'video host' => [['section_type' => 'video', 'video_url' => 'https://evil.test/watch?v=dQw4w9WgXcQ'], ['video_url']],
            'video missing' => [['section_type' => 'video'], ['video_url']],
            'divider' => [['section_type' => 'divider', 'divider_style' => 'x', 'divider_size' => 'xl'], ['divider_style', 'divider_size']],
        ];
    }

    #[DataProvider('rejected')]
    public function test_form_rejects(array $fields, array $errors): void
    {
        $before = StorefrontSection::count();
        $this->submit($fields)->assertSessionHasErrors($errors);
        $this->assertSame($before, StorefrontSection::count());
    }

    public function test_image_only_text_is_shown(): void
    {
        $img = '<div><img src="' . $this->upload('only.jpg') . '"></div>';
        $this->submit(['section_type' => 'text_block', 'text_block_html' => $img, 'is_enabled' => '1'])->assertSessionHasNoErrors();
        $this->section('image_text', ['image_url' => '', 'html' => str_replace('only', 'beside', $img)]);
        // An image from elsewhere is stripped, which leaves the block empty.
        $this->section('text_block', ['html' => '<div><img src="https://evil.test/x.jpg"></div>'], ['title' => 'Nothing left']);
        $this->shop('/')->assertSee($this->upload('only.jpg'), false)->assertSee($this->upload('beside.jpg'), false)->assertDontSee('Nothing left');
    }

    public function test_seo_block_is_homepage_only(): void
    {
        $page = $this->cmsPage();
        $this->submit(['section_type' => 'seo_block', 'page_id' => $page->id])->assertSessionHasErrors('section_type');
        $this->submit(['section_type' => 'text_block', 'text_block_html' => 'Hi', 'page_id' => $page->id])->assertSessionHasNoErrors();
        $this->assertSame(1, $page->sections()->count());
    }

    public function test_reorder_stays_in_one_list(): void
    {
        $ids = StorefrontSection::whereNull('page_id')->orderBy('sort_order')->pluck('id')->all();
        $url = $this->url('admin/appearance/sections/reorder');
        $this->asOwner()->postJson($url, ['order' => array_reverse($ids)])->assertOk()->assertJson(['success' => true]);
        $this->assertSame(array_reverse($ids), StorefrontSection::whereNull('page_id')->orderBy('sort_order')->pluck('id')->all());

        $other = $this->section('divider', [], ['page_id' => $this->cmsPage()->id]);
        $this->asOwner()->postJson($url, ['order' => [...$ids, $other->id]])->assertStatus(422);
    }

    public function test_every_type_renders_on_the_homepage(): void
    {
        $category = Category::where('slug', 'shoes-sneakers')->first();
        $this->tenant->update(['seo_heading' => 'SEO heading here']);
        \App\Models\Testimonial::create(['customer_name' => 'Zed Client', 'body' => 'Lovely', 'rating' => 5]);
        StorefrontSection::query()->whereNull('page_id')->delete();

        $this->section('hero_slider', ['slides' => [['image_url' => '', 'heading' => 'Hero heading', 'subheading' => '', 'cta_text' => '', 'cta_link' => '']]]);
        $this->section('product_carousel', ['source' => 'category', 'category_id' => $category->id, 'limit' => 4], ['title' => 'Carousel title']);
        $this->section('category_showcase', ['items' => [['category_id' => $category->id, 'override_label' => 'Showcase label', 'override_image_url' => null]]]);
        $this->section('tabbed_product_group', ['tabs' => [['tab_label' => 'Tab one', 'category_id' => $category->id, 'limit' => 4]]]);
        $this->section('testimonials', ['limit' => 3]);
        $this->section('image_gallery', ['images' => [['image_url' => 'https://x.test/g.jpg', 'caption' => 'Gallery caption']]]);
        $this->section('text_block', ['html' => '<div>Text body</div><script>evil()</script>']);
        $this->section('image_text', ['image_url' => 'https://x.test/it.jpg', 'html' => '', 'button_label' => 'Btn', 'button_url' => 'javascript:x'], ['title' => 'IT title']);
        $this->section('video', ['provider' => 'vimeo', 'id' => '123456', 'hash' => null, 'caption' => 'Vid caption']);
        $this->section('divider', ['style' => 'space', 'size' => 'lg']);
        $this->section('seo_block');
        $this->section('not_a_type', ['x' => 1]);
        $this->section('text_block', ['html' => '<div>Hidden body</div>'], ['is_enabled' => false]);

        $this->shop('/')->assertOk()
            ->assertSeeInOrder(['Hero heading', 'Carousel title', 'Classic Sport Sneaker', 'Showcase label', 'Tab one', 'Zed Client', 'Gallery caption',
                'Text body', 'IT title', 'player.vimeo.com/video/123456', 'data-divider="space-lg"', 'SEO heading here'], false)
            ->assertDontSee('evil()', false)->assertDontSee('javascript:x', false)->assertDontSee('Hidden body');
    }

    public function test_homepage_falls_back_to_new_arrivals(): void
    {
        StorefrontSection::query()->whereNull('page_id')->delete();
        $this->shop('/')->assertOk()->assertSee('New Arrivals')->assertSee('Classic Sport Sneaker');
    }

    public function test_only_the_owner_and_only_their_store(): void
    {
        $url = $this->url('admin/appearance/sections');
        $this->get($url)->assertRedirect($this->url('admin/login'));
        $this->actingAs($this->makeStaff(), 'client')->get($url)->assertForbidden();

        $foreign = StorefrontSection::withoutGlobalScopes()->create(['tenant_id' => $this->makeStore('other')[0]->id, 'section_type' => 'divider', 'config' => []]);
        app()->instance('tenant', $this->tenant);
        $this->asOwner()->get("{$url}/{$foreign->id}/edit")->assertNotFound();
        $this->asOwner()->delete("{$url}/{$foreign->id}")->assertNotFound();
    }

    public function test_admin_screens_open(): void
    {
        $section = StorefrontSection::first();
        foreach (['admin/appearance', 'admin/appearance/sections', 'admin/appearance/sections/create', "admin/appearance/sections/{$section->id}/edit"] as $path) {
            $this->asOwner()->get($this->url($path))->assertOk();
        }
    }
}
