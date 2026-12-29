<?php

namespace Tests\Feature\Builder;

use App\Models\StorefrontSection;
use App\Services\Builder\BlockRegistry;
use Tests\Support\StoreTestCase;

class BlockRegistryTest extends StoreTestCase
{
    public function test_every_block_is_complete(): void
    {
        foreach (app(BlockRegistry::class)->all() as $type => $block) {
            $this->assertSame($type, $block->type());
            $this->assertNotSame('', $block->label());
            $this->assertTrue(view()->exists($block->view()), "{$type}: view");

            // Every editable field is validated, and has a place in the config.
            $rules = array_keys($block->rules());
            foreach ($block->fields() as $field) {
                $this->assertContains($field['name'], $rules, $type);
                $this->assertArrayHasKey($field['name'], $block->defaults(), $type);
                foreach ($field['fields'] ?? [] as $sub) {
                    $this->assertContains("{$field['name']}.*.{$sub['name']}", $rules, $type);
                    foreach ($sub['fields'] ?? [] as $inner) {
                        $this->assertContains("{$field['name']}.*.{$sub['name']}.*.{$inner['name']}", $rules, $type);
                    }
                }
            }
        }
    }

    public function test_normalizing_a_stored_config_changes_nothing(): void
    {
        $configs = [
            'hero_slider' => ['slides' => [['image_url' => null, 'heading' => 'H', 'subheading' => null, 'cta_text' => null, 'cta_link' => null]]],
            'product_carousel' => ['source' => 'category', 'category_id' => 3, 'limit' => 4],
            'category_showcase' => ['items' => [['category_id' => 3, 'override_label' => 'x', 'override_image_url' => null]]],
            'tabbed_product_group' => ['tabs' => [['tab_label' => 'A', 'category_id' => 3, 'limit' => 4]]],
            'testimonials' => ['limit' => 2],
            'image_gallery' => ['images' => [['image_url' => 'https://x.test/a.jpg', 'caption' => 'c']]],
            'text_block' => ['html' => '<div>x</div>'],
            'image_text' => ['image_url' => 'https://x.test/a.jpg', 'alt' => 'a', 'html' => '', 'button_label' => '', 'button_url' => '', 'image_position' => 'right'],
            'video' => ['provider' => 'vimeo', 'id' => '123', 'hash' => null, 'url' => 'https://vimeo.com/123', 'caption' => ''],
            'divider' => ['style' => 'space', 'size' => 'sm'],
            'seo_block' => [],
            'columns' => ['columns' => [['items' => [['kind' => 'text', 'text' => 'x'], ['kind' => 'image', 'image_url' => 'https://x.test/a.jpg', 'alt' => '', 'url' => '']]], ['items' => []]]],
        ];
        foreach ($configs as $type => $config) {
            $this->assertEquals($config, app(BlockRegistry::class)->find($type)->normalize($config), $type);
        }
    }

    public function test_builder_rows_without_content_are_dropped(): void
    {
        $hero = app(BlockRegistry::class)->find('hero_slider');
        $this->assertCount(1, $hero->normalize(['slides' => [['heading' => 'No image'], ['heading' => null], 'junk']])['slides']);
    }

    public function test_style_is_null_by_default(): void
    {
        $this->assertNull(StorefrontSection::first()->style);
    }
}
