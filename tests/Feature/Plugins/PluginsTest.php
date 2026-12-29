<?php

namespace Tests\Feature\Plugins;

use App\Models\TenantPlugin;
use App\Plugins\PluginRegistry;
use App\Plugins\StorePlugins;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Tests\Support\StoreTestCase;

/** The Plugins screen, and the first plugin's tags on the storefront. */
class PluginsTest extends StoreTestCase
{
    private const SEO = 'admin/plugins/seo-tools';
    private const TAGS = '<meta name="google-site-verification" content="abc-123_XYZ">' . "\n" . '    <meta name="msvalidate.01" content="0F1E2D3C">' . "\n";

    private function turn(bool $on)
    {
        return $this->asOwner()->patch($this->url(self::SEO), ['on' => $on ? 1 : 0]);
    }

    private function save(array $settings)
    {
        return $this->asOwner()->put($this->url(self::SEO . '/settings'), $settings);
    }

    /** @return array<string, string> path => HTML, without the per-session token */
    private function storefront(): array
    {
        $html = [];
        foreach (['/', '/product/classic-sport-sneaker', '/category/shoes-sneakers', '/pages/about', '/cart', '/login'] as $path) {
            // Start every request clean, as real ones do.
            app()->forgetScopedInstances();
            collect(Route::getRoutes()->getRoutes())->each->flushController();
            $html[$path] = preg_replace('/(name="csrf-token" content=|name="_token" value=)"[^"]*"/', '$1""', $this->shop($path)->assertOk()->getContent());
        }

        return $html;
    }

    public function test_every_plugin_is_complete(): void
    {
        foreach (app(PluginRegistry::class)->all() as $key => $plugin) {
            $this->assertMatchesRegularExpression('/^[a-z0-9-]{1,50}$/', $key);
            $this->assertNotSame('', $plugin->name());
            $this->assertNotSame('', $plugin->description());
            $this->assertSame([], array_diff(array_keys($plugin->rules()), array_keys($plugin->defaults())), $key);
            foreach (array_filter([$plugin->settingsView(), $plugin->headView()]) as $view) {
                $this->assertTrue(View::exists($view), $view);
            }
        }
    }

    public function test_a_new_store_has_every_plugin_off(): void
    {
        $this->assertSame(0, TenantPlugin::withoutGlobalScopes()->count());
        $this->assertSame([], app(StorePlugins::class)->on());
        $this->asOwner()->get($this->url('admin/plugins'))->assertOk()->assertSee('SEO Tools')
            ->assertSee('aria-checked="false"', false)->assertDontSee('seo-tools/settings', false);
        $this->get($this->url(self::SEO . '/settings'))->assertNotFound();
        $this->save(['google_verification' => 'abc'])->assertNotFound();
    }

    /** Byte for byte: only the tags are added, and only while the plugin is on. */
    public function test_the_storefront_changes_only_by_the_tags_and_only_while_on(): void
    {
        $before = $this->storefront();

        $this->turn(true)->assertRedirect($this->url('admin/plugins'));
        $this->assertSame($before, $this->storefront(), 'on, nothing set yet');

        $this->save(['google_verification' => 'abc-123_XYZ', 'bing_verification' => '0F1E2D3C'])->assertSessionHasNoErrors();
        foreach ($this->storefront() as $path => $html) {
            $this->assertSame(1, substr_count(strstr($html, '</head>', true), self::TAGS), $path);
            $this->assertSame($before[$path], str_replace(self::TAGS, '', $html), $path);
        }

        $this->turn(false);
        $this->assertSame($before, $this->storefront(), 'off again');

        $this->turn(true);
        $this->shop('/')->assertSee(self::TAGS, false);
    }

    public function test_a_whole_meta_tag_can_be_pasted(): void
    {
        $this->turn(true);
        $this->save([
            'google_verification' => '<meta name="google-site-verification" content="abc-123_XYZ" />',
            'bing_verification' => "<meta content='0F1E2D3C' name='msvalidate.01'>",
        ])->assertSessionHasNoErrors();
        $this->shop('/')->assertSee(self::TAGS, false);
        $this->asOwner()->get($this->url(self::SEO . '/settings'))->assertOk()->assertSee('value="abc-123_XYZ"', false);

        $this->save(['google_verification' => '', 'bing_verification' => '0F1E2D3C'])->assertSessionHasNoErrors();
        $this->shop('/')->assertDontSee('google-site-verification')->assertSee('msvalidate.01');
    }

    public function test_anything_but_a_code_is_refused(): void
    {
        $this->turn(true);
        foreach (['"><script>alert(1)</script>', '<meta name="msvalidate.01" content="0F1E2D3C">', 'two words', ['a']] as $bad) {
            $this->save(['google_verification' => $bad])->assertSessionHasErrors('google_verification');
        }
        $this->assertNull(app(StorePlugins::class)->settings(app(PluginRegistry::class)->find('seo-tools'))['google_verification']);
    }

    public function test_only_the_owner_manages_plugins(): void
    {
        $this->asOwner()->get($this->url('admin/products'))->assertSee('/admin/plugins"', false);

        $this->actingAs($this->makeStaff(), 'client');
        $this->get($this->url('admin/products'))->assertOk()->assertDontSee('/admin/plugins"', false);
        $this->get($this->url('admin/plugins'))->assertForbidden();
        $this->patch($this->url(self::SEO), ['on' => 1])->assertForbidden();
        $this->put($this->url(self::SEO . '/settings'), ['google_verification' => 'abc'])->assertForbidden();
        $this->assertSame(0, TenantPlugin::count());
    }

    public function test_one_stores_plugins_do_not_touch_another_store(): void
    {
        $this->turn(true);
        $this->save(['google_verification' => 'abc-123_XYZ']);

        $this->makeStore('other');
        auth('client')->forgetUser();
        $this->get($this->url('/', 'other'))->assertOk()->assertDontSee('google-site-verification');
        $this->shop('/')->assertSee('google-site-verification');
    }

    public function test_an_unknown_plugin_is_not_found_and_its_row_is_ignored(): void
    {
        $this->asOwner()->patch($this->url('admin/plugins/nope'), ['on' => 1])->assertNotFound();
        TenantPlugin::create(['plugin_key' => 'removed-plugin', 'is_enabled' => true]);
        $this->shop('/')->assertOk();
        $this->asOwner()->get($this->url('admin/plugins'))->assertOk();
    }
}
