<?php

namespace Tests\Feature\Theme;

use App\Services\Theme\ThemeRegistry;
use App\Services\Theme\ThemeStyle;
use App\Services\Theme\ThemeSwitcher;
use Tests\Support\StoreTestCase;

class ThemeStyleTest extends StoreTestCase
{
    private function save(array $style)
    {
        return $this->asOwner()->put($this->url('admin/appearance/style'), $style);
    }

    public function test_the_choices_reach_the_store_and_stay_with_their_theme(): void
    {
        $this->shop('/')->assertSee('class="h-full bg-slate-50">', false);
        $this->asOwner()->get($this->url('admin/appearance'))->assertOk()->assertSee('Theme Style')->assertSee('name="button_corners"', false);

        $this->save(['heading_size' => 'lg', 'text_size' => '', 'button_corners' => 'pill', 'button_style' => 'outline', 'page_width' => 'wide'])
            ->assertSessionHasNoErrors()->assertRedirect($this->url('admin/appearance') . '#style');
        $this->shop('/')->assertSee('class="h-full bg-slate-50" data-heading-size="lg" data-button-corners="pill" data-button-style="outline" data-page-width="wide">', false)
            ->assertSee('--button-ink: #4f46e5;', false);

        $themes = app(ThemeRegistry::class);
        $switch = app(ThemeSwitcher::class);
        \App\Models\ThemeListing::query()->delete();
        $switch->switch($this->tenant, $themes->find('boutique'));
        $this->assertSame([], ThemeStyle::of($this->tenant, $themes->find('boutique')));
        $switch->saveStyle($this->tenant, ['page_width' => 'narrow']);
        $switch->switch($this->tenant, $themes->find('classic'));
        $this->assertSame('pill', ThemeStyle::of($this->tenant, $themes->find('classic'))['button_corners']);
        $this->assertSame(['page_width' => 'narrow'], ThemeStyle::of($this->tenant, $themes->find('boutique')));

        $this->save([])->assertSessionHasNoErrors();
        $this->shop('/')->assertSee('class="h-full bg-slate-50">', false);
    }

    public function test_only_known_choices_of_the_owner(): void
    {
        $this->save(['page_width' => 'huge" onload="x'])->assertSessionHasErrors('page_width');
        $this->save(['page_width' => ['wide']])->assertSessionHasErrors('page_width');
        $this->assertSame(['text_size' => 'lg'], ThemeStyle::clean(['text_size' => 'lg', 'page_width' => 'x', 'other' => 'sm', 'heading_size' => ['lg']]));
        $this->actingAs($this->makeStaff(), 'client')->put($this->url('admin/appearance/style'), [])->assertForbidden();
    }

    public function test_a_light_button_color_is_not_used_as_text_on_white(): void
    {
        $this->assertSame('#4f46e5', ThemeStyle::readable('#4f46e5', '#111111'));
        $this->assertSame('#111111', ThemeStyle::readable('#facc15', '#111111'));
    }
}
