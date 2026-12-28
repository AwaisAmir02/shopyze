<?php

namespace Tests\Feature\Regression;

use App\Support\RichText;
use Tests\Support\StoreTestCase;

class RichTextTest extends StoreTestCase
{
    public function test_sanitize(): void
    {
        $this->assertSame('<h2>A</h2><div><strong>b</strong></div>', RichText::sanitize('<h1>A</h1><div style="x" onclick="y"><strong>b</strong></div><script>z</script><iframe src="https://x"></iframe>'));
        $this->assertStringNotContainsString('javascript:', RichText::sanitize('<a href="javascript:alert(1)">x</a>'));
    }

    public function test_only_this_stores_images_are_kept(): void
    {
        $own = $this->upload();
        $this->assertSame('<div>a<img src="' . $own . '" alt="" /></div>', RichText::sanitize('<div>a<img src="' . $own . '" onerror="x"></div>'));
        foreach (['https://evil.test/x.jpg', '/storage/uploads/999/x.jpg', 'data:image/png;base64,AA', "/storage/uploads/{$this->tenant->id}/../9/x.jpg"] as $src) {
            $this->assertStringNotContainsString('<img', RichText::sanitize('<div>a<img src="' . $src . '"></div>'), $src);
        }
    }

    public function test_headings_survive_the_editor(): void
    {
        $html = '<h2>Question</h2><div>Answer</div>';
        $this->assertSame('<h1>Question</h1><div>Answer</div>', RichText::forEditor($html));
        $this->assertSame($html, RichText::sanitize(RichText::forEditor($html)));
        $faq = \App\Models\Page::where('slug', 'faq')->first()->sections->first();
        $this->asOwner()->get($this->url("admin/appearance/sections/{$faq->id}/edit"))->assertSee('&lt;h1&gt;How do I track my order?&lt;/h1&gt;', false);
    }

    public function test_blank_and_plain_text(): void
    {
        foreach ([null, '', '<div><br></div>', '<div>&nbsp;</div>'] as $blank) {
            $this->assertTrue(RichText::isBlank($blank));
        }
        $this->assertFalse(RichText::isBlank('<div>x</div>'));
        $this->assertFalse(RichText::isBlank('<div><img src="/a.jpg" alt="" /></div>'));
        $this->assertSame('One Two', RichText::plainText('<div>One</div><div>Two</div>'));
    }
}
