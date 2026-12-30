{{-- A small drawing of a store in $storeTheme (App\Services\Theme\StoreTheme): its colors, fonts, corners and card style. --}}
@php
    $theme = $storeTheme->theme;
    $corner = $theme->tokens['radius-2xl'] ?? '1rem';
    $button = $theme->tokens['theme-button-radius'] ?? '0.75rem';
    $ink = $theme->isClassic() ? '#0f172a' : $storeTheme->color('text_color');
    $paper = $theme->isClassic() ? '#f8fafc' : $storeTheme->color('background_color');
    $card = [
        'flat' => 'border: 1px solid transparent;',
        'soft' => 'border: 1px solid transparent; box-shadow: 0 6px 14px -6px rgb(0 0 0 / 0.3);',
        'outlined' => "border: 2px solid {$ink};",
        'hairline' => 'border: 1px solid #d4d4d8;',
        'tinted' => "border: 1px solid transparent; background-color: color-mix(in srgb, {$storeTheme->color('accent_color')} 7%, white);",
        'lined' => "border-bottom: 2px solid color-mix(in srgb, {$ink} 25%, white); background-color: transparent;",
    ][$theme->cards] ?? 'border: 1px solid #f1f5f9; box-shadow: 0 1px 3px rgb(0 0 0 / 0.12);';
@endphp
<div aria-hidden="true" class="h-48 overflow-hidden border-b border-slate-100" style="background-color: {{ $paper }}; color: {{ $ink }}; font-family: {{ $storeTheme->fontFamily() }};">
    <div class="h-3" style="background-color: {{ $ink }};"></div>
    <div class="bg-white px-4 py-2 flex items-center justify-between">
        <span class="text-xs font-bold">{{ app('tenant')->name }}</span>
        <span class="w-10 h-2.5" style="background-color: {{ $storeTheme->color('accent_color') }}; border-radius: {{ $button }};"></span>
    </div>
    <div class="px-4 pt-3 space-y-2.5">
        <p class="text-base font-bold leading-none" style="font-family: {!! $theme->headingFont['family'] ?? 'inherit' !!};">New arrivals</p>
        <div class="grid grid-cols-3 gap-2.5">
            @for($i = 0; $i < 3; $i++)
                <div class="bg-white overflow-hidden" style="border-radius: calc({{ $corner }} * 0.6); {{ $card }}">
                    <div class="h-10" style="background-color: color-mix(in srgb, {{ $storeTheme->color('accent_color') }} 18%, white);"></div>
                    <div class="p-1.5 space-y-1">
                        <div class="text-[9px] font-bold leading-none">Product</div>
                        <div class="text-[7px] font-bold text-center py-1" style="background-color: {{ $storeTheme->color($theme->isClassic() ? 'accent_color' : 'button_color') }}; color: {{ $theme->isClassic() ? '#ffffff' : $storeTheme->color('button_text_color') }}; border-radius: {{ $button }}; {{ $theme->buttons === 'caps' ? 'text-transform: uppercase;' : '' }}">Add to Cart</div>
                    </div>
                </div>
            @endfor
        </div>
    </div>
</div>
