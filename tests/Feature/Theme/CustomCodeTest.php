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

    public function test_it_has_a_limit_and_is_for_the_owner(): void
    {
        $this->save(['custom_css' => str_repeat('é', StoreCode::MAX_LENGTH + 1)])->assertSessionHasErrors('custom_css');
        $this->save(['custom_css' => $longest = str_repeat('é', StoreCode::MAX_LENGTH)])->assertSessionHasNoErrors();
        $this->assertSame($longest, $this->tenant->fresh()->custom_css);
        auth('client')->forgetUser();
        $this->actingAs($this->makeStaff(), 'client')->put($this->url('admin/appearance/code'), ['custom_css' => 'x'])->assertForbidden();
    }
}
