<?php

namespace Tests\Feature\Builder;

use App\Models\BuilderDraft;
use App\Models\StorefrontSection;
use App\Services\Builder\BlockRegistry;
use App\Services\Builder\BlockStyle;
use Illuminate\Support\HtmlString;
use Illuminate\Testing\TestResponse;
use Tests\Support\StoreTestCase;

class StyleAndNewBlocksTest extends StoreTestCase
{
    private function change(string $method, string $path, array $data = []): TestResponse
    {
        return $this->asOwner()->json($method, $this->url("admin/builder/home/{$path}"), $data + ['revision' => BuilderDraft::value('revision')]);
    }

    private function add(string $type): string
    {
        $this->asOwner()->getJson($this->url('admin/builder/home/draft'))->assertOk();

        return $this->change('POST', 'blocks', ['type' => $type])->assertCreated()->json('uid');
    }

    public function test_image_block(): void
    {
        $uid = $this->add('image');
        $this->change('POST', 'publish')->assertStatus(422)->assertJsonPath("errors.blocks\\.{$uid}", null)->assertJsonFragment(['Image: Choose an image.']);
        $this->change('PATCH', "blocks/{$uid}", ['config' => ['image_url' => 'https://x.test/a.jpg', 'link_url' => 'javascript:x', 'width' => 'small']])->assertStatus(422)->assertJsonValidationErrors('config.link_url');
        $this->change('PATCH', "blocks/{$uid}", ['config' => ['image_url' => $this->upload(), 'alt' => 'A "shoe"', 'caption' => 'Cap', 'link_url' => '/cart', 'width' => 'small']])->assertOk();
        $this->change('POST', 'publish')->assertOk();
        $this->shop('/')->assertSee('src="' . $this->upload() . '" alt="A &quot;shoe&quot;"', false)->assertSee('max-w-xs', false)->assertSee('Cap')->assertDontSee('block-styled', false);
    }

    public function test_button_block(): void
    {
        $uid = $this->add('button');
        $this->change('PATCH', "blocks/{$uid}", ['config' => ['label' => 'Buy <b>', 'url' => 'javascript:alert(1)', 'look' => 'solid']])->assertStatus(422)->assertJsonValidationErrors('config.url');
        $this->change('PATCH', "blocks/{$uid}", ['config' => ['label' => 'Buy <b>', 'url' => '/pages/about', 'look' => 'outline']])->assertOk();
        $this->change('POST', 'publish')->assertOk();
        $this->shop('/')->assertSee('Buy &lt;b&gt;</a>', false)->assertSee('data-section="button"', false);

        // A link stored some other way is still checked when it renders.
        StorefrontSection::where('section_type', 'button')->update(['config' => ['label' => 'Bad', 'url' => 'javascript:x']]);
        $this->shop('/')->assertDontSee('data-section="button"', false);
    }

    public function test_columns_hold_small_blocks(): void
    {
        $uid = $this->add('columns');
        $panel = $this->asOwner()->get($this->url("admin/builder/home/blocks/{$uid}"))->assertOk()
            ->assertSee('name="config[columns][0][items][1][text]"', false)
            ->assertSee('data-repeater-template="__i1__"', false)->assertSee('data-repeater-template="__i3__"', false)
            ->assertSee('name="config[columns][__i1__][items][__i3__][kind]"', false);
        $this->assertStringContainsString('data-when=', $panel->getContent());

        $items = fn (array ...$items) => ['config' => ['columns' => ['n0' => ['items' => $items], 'n1' => ['items' => []]]]];
        $this->change('PATCH', "blocks/{$uid}", $items(['kind' => 'button', 'text' => 'Go', 'url' => 'javascript:x']))->assertStatus(422)->assertJsonValidationErrors('config.columns.n0.items.0.url');
        $this->change('PATCH', "blocks/{$uid}", $items(['kind' => 'image', 'image_url' => '/storage/uploads/999/x.jpg']))->assertStatus(422)->assertJsonValidationErrors('config.columns.n0.items.0.image_url');
        $this->change('PATCH', "blocks/{$uid}", ['config' => ['columns' => array_fill(0, 5, ['items' => []])]])->assertStatus(422)->assertJsonValidationErrors('config.columns');
        $this->change('PATCH', "blocks/{$uid}", $items(['kind' => 'button', 'text' => 'Go', 'url' => '']))->assertOk();
        $this->change('POST', 'publish')->assertStatus(422)->assertJsonFragment(['Columns: Give the button a link.']);

        $this->change('PATCH', "blocks/{$uid}", $items(['kind' => 'heading', 'text' => 'Our <b>story</b>'], ['kind' => 'text', 'text' => ''],
            ['kind' => 'image', 'image_url' => $this->upload(), 'alt' => 'Shop', 'url' => ''], ['kind' => 'button', 'text' => 'Go', 'url' => '/cart']))->assertOk();
        $this->change('POST', 'publish')->assertOk();
        $config = StorefrontSection::where('section_type', 'columns')->first()->config;
        $this->assertCount(2, $config['columns']);
        $this->assertCount(3, $config['columns'][0]['items']);
        $this->shop('/')->assertOk()->assertSee('md:grid-cols-2', false)->assertSee('Our &lt;b&gt;story&lt;/b&gt;', false)->assertSee('alt="Shop"', false)->assertSee('href="/cart"', false);

        $config['columns'][0]['items'][2]['url'] = 'javascript:x';
        StorefrontSection::where('section_type', 'columns')->update(['config' => $config]);
        $this->shop('/')->assertOk()->assertSee('Our &lt;b&gt;', false)->assertDontSee('javascript:x', false);
    }

    public function test_new_blocks_are_edited_in_the_builder_only(): void
    {
        $this->asOwner()->get($this->url('admin/appearance/sections/create'))->assertDontSee('value="button"', false)->assertSee('value="text_block"', false);
        $this->asOwner()->post($this->url('admin/appearance/sections'), ['section_type' => 'button'])->assertSessionHasErrors('section_type');

        $button = $this->section('button', ['label' => 'Go', 'url' => '/', 'look' => 'solid']);
        $builder = $this->url("admin/builder/home?block=s{$button->id}");
        $this->asOwner()->get($this->url("admin/appearance/sections/{$button->id}/edit"))->assertRedirect($builder);
        $this->asOwner()->put($this->url("admin/appearance/sections/{$button->id}"), ['section_type' => 'text_block'])->assertRedirect($builder);
        $this->assertSame('button', $button->fresh()->section_type);
        $this->asOwner()->get($builder)->assertSee("data-select=\"s{$button->id}\"", false);
        $this->asOwner()->get($this->url('admin/appearance/sections'))->assertOk();
    }

    public function test_style_is_saved_published_and_undone(): void
    {
        $uid = $this->add('text_block');
        $style = ['background_color' => '#112233', 'text_color' => '#ffffff', 'padding' => 'lg', 'align' => 'center'];
        $this->change('PATCH', "blocks/{$uid}", ['config' => ['html' => 'Styled'], 'style' => $style])->assertOk();
        $this->shop('/')->assertDontSee('Styled');
        $this->change('POST', 'publish')->assertOk();
        $this->assertEquals($style, StorefrontSection::latest('id')->first()->style);
        $this->shop('/')->assertSee('<div class="block-styled" data-bg data-text data-padding="lg" data-align="center" style="--block-bg:#112233;--block-text:#ffffff;">', false);

        // Clearing every field is the same as never having set one.
        $this->change('PATCH', "blocks/{$uid}", ['style' => ['background_color' => '', 'text_color' => '', 'padding' => '', 'align' => '']])->assertOk();
        $this->assertNull(BuilderDraft::first()->block($uid)['style']);
        $this->change('POST', 'publish')->assertOk();
        $this->assertNull(StorefrontSection::latest('id')->first()->style);
        $this->shop('/')->assertSee('Styled')->assertDontSee('block-styled', false);

        $this->change('POST', 'undo-publish')->assertOk();
        $this->assertEquals($style, StorefrontSection::latest('id')->first()->style);
    }

    public function test_style_is_validated_and_checked_again_on_render(): void
    {
        $uid = $this->add('text_block');
        $this->change('PATCH', "blocks/{$uid}", ['style' => ['background_color' => 'red;}', 'padding' => 'huge']])
            ->assertStatus(422)->assertJsonValidationErrors(['style.background_color', 'style.padding']);

        $this->section('text_block', ['html' => 'Raw row'], ['style' => ['background_color' => '#fff"><script>', 'align' => 'center" x="', 'other' => 'x']]);
        $this->shop('/')->assertSee('Raw row')->assertDontSee('block-styled', false);
    }

    public function test_blocks_only_take_the_styles_they_support(): void
    {
        $all = ['background_color' => '#000000', 'text_color' => '#ffffff', 'text_size' => 'lg', 'align' => 'right', 'padding' => 'sm', 'padding_top' => 'xl', 'padding_bottom' => 'none',
            'width' => 'full', 'columns' => '3', 'columns_phone' => '1', 'border_width' => '2', 'border_color' => '#ff0000', 'radius' => 'lg', 'hide_on' => 'phone'];
        $this->assertSame(BlockStyle::ALL, array_keys($all));
        foreach (app(BlockRegistry::class)->all() as $type => $block) {
            $this->assertSame(array_values(array_intersect(BlockStyle::ALL, $block->styles())), array_keys(BlockStyle::normalize($block, $all)), $type);
            $this->assertSame($block->styles(), array_column(BlockStyle::fields($block), 'name'), $type);
            foreach ([null, [], ['align' => null]] as $none) {
                $this->assertSame('<p>x</p>', (string) BlockStyle::apply($block, $none, new HtmlString('<p>x</p>')), $type);
            }
        }
    }

    public function test_every_style_reaches_the_page(): void
    {
        $uid = $this->add('product_carousel');
        $style = ['padding_top' => 'xl', 'padding_bottom' => 'none', 'width' => 'full', 'columns' => '3', 'columns_phone' => '1', 'text_size' => 'lg',
            'border_width' => '2', 'border_color' => '#ff0000', 'radius' => 'none', 'hide_on' => 'phone'];
        $this->change('PATCH', "blocks/{$uid}", ['style' => $style])->assertOk()->assertJsonPath('html', fn ($html) => str_contains($html, 'data-hide-on="phone"'));
        $this->change('POST', 'publish')->assertOk();
        $this->shop('/')->assertSee('<div class="block-styled" data-border-color data-padding-top="xl" data-padding-bottom="none" data-text-size="lg" data-width="full" data-columns="3" data-columns-phone="1" data-border-width="2" data-radius="none" data-hide-on="phone" style="--block-border-color:#ff0000;">', false);

        $this->asOwner()->get($this->url("admin/builder/home/blocks/{$uid}"))->assertOk()
            ->assertSeeInOrder(['Color and text', 'Spacing', 'Layout', 'Border and corners', 'Visibility'])->assertSee('<option value="3" selected>', false);
    }

    public function test_an_unknown_style_value_is_refused(): void
    {
        $uid = $this->add('product_carousel');
        foreach (['padding_top' => '4rem', 'width' => '100%', 'columns' => '7', 'columns_phone' => '3', 'border_width' => '3', 'border_color' => 'red;}', 'radius' => 'x', 'hide_on' => 'tv', 'text_size' => '"><script>'] as $key => $value) {
            $this->change('PATCH', "blocks/{$uid}", ['style' => [$key => $value]])->assertStatus(422)->assertJsonValidationErrors("style.{$key}");
        }
    }

    public function test_the_section_form_leaves_the_style_alone(): void
    {
        $section = $this->section('text_block', ['html' => 'A'], ['style' => ['align' => 'center']]);
        $this->asOwner()->put($this->url("admin/appearance/sections/{$section->id}"), ['section_type' => 'text_block', 'text_block_html' => 'B', 'is_enabled' => '1'])->assertSessionHasNoErrors();
        $this->assertSame([['html' => 'B'], ['align' => 'center']], [$section->fresh()->config, $section->fresh()->style]);
    }
}
