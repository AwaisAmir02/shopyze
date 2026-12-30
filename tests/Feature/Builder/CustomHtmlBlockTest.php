<?php

namespace Tests\Feature\Builder;

use App\Models\BuilderDraft;
use App\Services\Builder\Blocks\CustomHtmlBlock;
use DOMDocument;
use DOMElement;
use Illuminate\Testing\TestResponse;
use Tests\Support\StoreTestCase;

class CustomHtmlBlockTest extends StoreTestCase
{
    private function change(string $method, string $path, array $data = []): TestResponse
    {
        return $this->asOwner()->json($method, $this->url("admin/builder/home/{$path}"), $data + ['revision' => BuilderDraft::value('revision')]);
    }

    /** The block's frame as a browser reads it, on the home page. */
    private function frame(array $config, array $attrs = []): DOMElement
    {
        $this->section('custom_html', $config, $attrs);
        $page = new DOMDocument();
        @$page->loadHTML('<?xml encoding="utf-8">' . $this->shop('/')->assertOk()->getContent());
        $frames = array_filter(iterator_to_array($page->getElementsByTagName('iframe')), fn ($frame) => $frame->hasAttribute('data-custom-html'));
        $this->assertCount(1, $frames);

        return reset($frames);
    }

    public function test_it_is_edited_and_published_like_any_block(): void
    {
        $this->asOwner()->getJson($this->url('admin/builder/home/draft'))->assertOk();
        $uid = $this->change('POST', 'blocks', ['type' => 'custom_html'])->assertCreated()->json('uid');
        $this->asOwner()->get($this->url("admin/builder/home/blocks/{$uid}"))->assertOk()->assertSee('font-mono', false);
        $this->change('PATCH', "blocks/{$uid}", ['config' => ['html' => str_repeat('a', CustomHtmlBlock::MAX_LENGTH + 1), 'css' => '']])->assertStatus(422);
        $this->change('PATCH', "blocks/{$uid}", ['config' => ['html' => '', 'css' => '']])->assertOk();
        $this->change('POST', 'publish')->assertStatus(422)->assertSee('Write some HTML.');
        $this->change('PATCH', "blocks/{$uid}", ['config' => ['html' => '<p>Mine</p>', 'css' => 'p { color: red }'], 'style' => ['padding' => 'lg']])
            ->assertOk()->assertJsonPath('html', fn ($html) => str_contains($html, 'data-custom-html'));
        $this->shop('/')->assertDontSee('Mine');
        $this->change('POST', 'publish')->assertOk();
        $this->shop('/')->assertSee('data-padding="lg"', false)->assertSee('&lt;p&gt;Mine&lt;/p&gt;', false);
        foreach (['header', 'footer'] as $region) {
            $this->asOwner()->get($this->url("admin/builder/{$region}"))->assertSee('data-add-block="custom_html"', false);
        }
    }

    public function test_the_frame_is_another_site_to_the_browser(): void
    {
        $frame = $this->frame(['html' => '<p>x</p>', 'css' => '']);
        $this->assertStringContainsString('allow-scripts', $frame->getAttribute('sandbox'));
        // Either of these would give the code the shopper's session, or the owner's.
        $this->assertStringNotContainsString('allow-same-origin', $frame->getAttribute('sandbox'));
        $this->assertFalse($frame->hasAttribute('src'));
        $this->assertDoesNotMatchRegularExpression('/allow-top-navigation(\s|$)/', $frame->getAttribute('sandbox'));
    }

    public function test_the_code_stays_in_its_frame_and_the_server_runs_none_of_it(): void
    {
        $html = '"></iframe><script>alert("out")</script><?php echo 6*7; ?>{{ 6*7 }}@php echo 6*7; @endphp{!! config("app.key") !!}<b>ü</b>&amp;';
        $frame = $this->frame(['html' => $html, 'css' => 'p{}</style><script>alert("css")</script>']);

        // To the browser all of it is the text of one attribute, exactly as it was written.
        $this->assertStringContainsString($html, $frame->getAttribute('srcdoc'));
        $this->assertStringNotContainsString('p{}</style>', $frame->getAttribute('srcdoc'));
        $page = $this->shop('/')->getContent();
        $this->assertStringNotContainsString('<script>alert(', $page);
        $this->assertStringNotContainsString((string) config('app.key'), $page);
    }

    public function test_the_frame_has_the_look_of_the_store(): void
    {
        $this->tenant->update(['theme' => 'boutique', 'accent_color' => '#123456']);
        $code = $this->frame(['html' => '<p>x</p>', 'css' => ''], ['style' => ['text_color' => '#abcdef']])->getAttribute('srcdoc');
        $this->assertStringContainsString('--accent-color: #123456;', $code);
        $this->assertStringContainsString('color: #abcdef;', $code);
        $this->assertStringContainsString('font-family: Lato, sans-serif;', $code);
        $this->assertStringContainsString('<base target="_top">', $code);
    }
}
