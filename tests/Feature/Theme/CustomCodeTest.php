<?php

namespace Tests\Feature\Theme;

use App\Support\StoreCode;
use Tests\Support\StoreTestCase;

class CustomCodeTest extends StoreTestCase
{
    private function save(array $code)
    {
        return $this->asOwner()->put($this->url('admin/appearance/code'), $code);
    }

    public function test_custom_css_is_on_every_page_of_this_store_only(): void
    {
        $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        $this->get($this->url(''))->assertDontSee('data-custom-css', false);
        $this->save(['custom_css' => '.product-card > a::after { content: "é & <b>"; }'])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->get($this->url('admin/appearance'))->assertOk()->assertSee('.product-card &gt; a::after', false)->assertDontSee('data-custom-css', false);
        foreach (['', 'cart', 'login'] as $page) {
            $this->get($this->url($page))->assertOk()->assertSee('<style data-custom-css>.product-card > a::after { content: "é & <b>"; }</style>', false);
        }
        $this->get($this->url('', 'other'))->assertOk()->assertDontSee('data-custom-css', false);
        $this->save(['custom_css' => ''])->assertSessionHasNoErrors();
        $this->get($this->url(''))->assertDontSee('data-custom-css', false);
    }

    public function test_css_cannot_end_its_own_element(): void
    {
        $this->save(['custom_css' => '/* </style><script>alert(1)</script> */']);
        $this->get($this->url('cart'))->assertSee('/* <\/style><script>alert(1)</script> */</style>', false);
    }

    public function test_custom_js_is_at_the_end_of_the_page(): void
    {
        $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        $this->save(['custom_js' => 'if (1 < 2 && true) { window.x = "</script><!-- <script>"; }'])->assertSessionHasNoErrors();
        $html = $this->get($this->url('cart'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<script data-custom-js>\s*if \(1 < 2 && true\) \{ window\.x = "<\\\\/script><\\\\!-- <script>"; \}\s*</script>\s*</body>#', $html);
        $this->get($this->url('', 'other'))->assertDontSee('data-custom-js', false);
        // Not in the dashboard, nor in the page builder.
        $this->get($this->url('admin/appearance'))->assertSee('your own responsibility')->assertDontSee('data-custom-js', false);
        $this->get($this->url('admin/builder/home/canvas'))->assertOk()->assertDontSee('data-custom-js', false);
        $this->get($this->url('admin/builder/header/canvas'))->assertOk()->assertDontSee('data-custom-js', false);
    }

    public function test_code_can_be_looked_at_before_it_is_saved(): void
    {
        $this->save(['custom_css' => 'body { color: red }', 'custom_js' => 'saved()']);
        $preview = $this->url('admin/appearance/code/preview');
        $this->put($preview, ['custom_css' => null, 'custom_js' => 'tried()'])->assertOk()
            ->assertSee('tried()')->assertDontSee('saved()')->assertDontSee('data-custom-css', false)->assertSee('noindex');
        $this->assertSame('saved()', $this->tenant->fresh()->custom_js);
        $this->get($this->url('cart'))->assertSee('saved()')->assertDontSee('tried()');
        auth('client')->forgetUser();
        $this->actingAs($this->makeStaff(), 'client')->put($preview, ['custom_js' => 'x'])->assertForbidden();
    }

    public function test_it_has_a_limit_and_is_for_the_owner(): void
    {
        $this->save(['custom_css' => str_repeat('é', StoreCode::MAX_LENGTH + 1)])->assertSessionHasErrors('custom_css');
        $this->save(['custom_css' => $longest = str_repeat('é', StoreCode::MAX_LENGTH)])->assertSessionHasNoErrors();
        $this->assertSame($longest, $this->tenant->fresh()->custom_css);
        auth('client')->forgetUser();
        $this->actingAs($this->makeStaff(), 'client')->put($this->url('admin/appearance/code'), ['custom_css' => 'x'])->assertForbidden();
    }
}
