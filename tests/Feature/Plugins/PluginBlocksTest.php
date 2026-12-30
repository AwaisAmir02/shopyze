<?php

namespace Tests\Feature\Plugins;

use App\Models\BuilderDraft;
use App\Models\StorefrontSection;
use App\Plugins\PluginRegistry;
use App\Plugins\StorePlugins;
use App\Services\Builder\BlockRegistry;
use Illuminate\Testing\TestResponse;
use Tests\Support\StoreTestCase;

/** Page builder blocks that come with a plugin, by the Trust Badges plugin. */
class PluginBlocksTest extends StoreTestCase
{
    private const TYPE = 'trust_badges_badges';

    private function turn(bool $on): void
    {
        $this->asOwner()->patch($this->url('admin/plugins/trust-badges'), ['on' => $on ? 1 : 0])->assertSessionHas('success');
    }

    private function change(string $method, string $path, array $data = []): TestResponse
    {
        return $this->asOwner()->json($method, $this->url("admin/builder/home/{$path}"), $data + ['revision' => BuilderDraft::value('revision')]);
    }

    private function builder(string $context = 'home'): TestResponse
    {
        return $this->asOwner()->get($this->url("admin/builder/{$context}"))->assertOk();
    }

    public function test_the_types_begin_with_the_key_of_their_plugin(): void
    {
        foreach (app(PluginRegistry::class)->all() as $key => $plugin) {
            foreach ($plugin->blocks() as $block) {
                $this->assertStringStartsWith(str_replace('-', '_', $key) . '_', $block->type());
                $this->assertSame($block->type(), app(BlockRegistry::class)->find($block->type())->type());
            }
        }
        $this->assertNotNull(app(BlockRegistry::class)->find(self::TYPE));
    }

    public function test_the_block_is_offered_only_while_the_plugin_is_on(): void
    {
        $this->builder()->assertDontSee('data-add-block="' . self::TYPE . '"', false);
        $this->change('POST', 'blocks', ['type' => self::TYPE])->assertStatus(422);

        $this->turn(true);
        $this->builder()->assertSee('data-add-block="' . self::TYPE . '"', false);
        $this->builder('footer')->assertSee('data-add-block="' . self::TYPE . '"', false);
        $this->builder('header')->assertDontSee('data-add-block="' . self::TYPE . '"', false);
        $this->change('POST', 'blocks', ['type' => self::TYPE])->assertCreated()->assertSee('Cash on delivery');

        // Another store has its own plugins.
        $this->assertFalse(app(StorePlugins::class)->isOn(app(PluginRegistry::class)->find('trust-badges'), $this->makeStore('other')[0]));
    }

    public function test_turning_the_plugin_off_hides_the_block_and_keeps_it(): void
    {
        $this->turn(true);
        $this->builder();
        $uid = $this->change('POST', 'blocks', ['type' => self::TYPE])->json('uid');
        $this->change('PATCH', "blocks/{$uid}", ['title' => 'Why us', 'config' => ['look' => 'boxes'], 'style' => ['align' => 'center']])->assertOk();
        $this->change('PATCH', "blocks/{$uid}", ['config' => ['look' => 'x']])->assertStatus(422);
        $this->change('POST', 'publish')->assertOk();
        $this->shop('/')->assertSeeInOrder(['data-align="center"', 'data-section="trust-badges"', 'Why us', 'Cash on delivery'], false);

        $this->turn(false);
        $this->shop('/')->assertOk()->assertDontSee('data-section="trust-badges"', false)->assertDontSee('Why us');
        $this->asOwner()->get($this->url('admin/builder/home/canvas'))->assertOk()->assertSee('the Trust Badges plugin is off');
        $this->asOwner()->get($this->url("admin/builder/home/blocks/{$uid}"))->assertOk();
        // Other changes can still be published, and leave it where it is.
        $this->change('POST', 'blocks', ['type' => 'divider'])->assertCreated();
        $this->change('POST', 'publish')->assertOk();
        $this->assertSame(['look' => 'boxes'], StorefrontSection::where('section_type', self::TYPE)->sole()->config);

        $this->turn(true);
        $this->shop('/')->assertSee('Why us');
    }

    public function test_the_block_shows_what_is_in_the_settings_of_the_plugin(): void
    {
        $this->turn(true);
        $this->section(self::TYPE, ['look' => 'plain']);
        $save = fn (array $settings) => $this->asOwner()->put($this->url('admin/plugins/trust-badges/settings'), $settings + app(PluginRegistry::class)->find('trust-badges')->defaults());

        $this->asOwner()->get($this->url('admin/plugins/trust-badges/settings'))->assertOk()->assertSee('value="Cash on delivery"', false)->assertSee('Badge 6');
        $save(['icon_1' => 'skull'])->assertSessionHasErrors('icon_1');
        $save(['text_1' => str_repeat('a', 61)])->assertSessionHasErrors('text_1');
        $save(['icon_1' => 'gift', 'text_1' => 'Free <b>wrap</b>', 'text_2' => ''])->assertSessionHasNoErrors();
        $this->shop('/')->assertSee('Free &lt;b&gt;wrap&lt;/b&gt;', false)->assertDontSee('Cash on delivery')->assertDontSee('Secure checkout')->assertSee('We answer your questions');

        $save(['text_1' => '', 'text_2' => '', 'text_3' => ''])->assertSessionHasNoErrors();
        $this->shop('/')->assertOk()->assertDontSee('data-section="trust-badges"', false);
    }
}
