{{--
    The hero, full-bleed in the layout's 'hero' slot. Only the first one shows.
    Expects $sections and $tenant.
--}}
@inject('renderer', \App\Services\Storefront\SectionRenderer::class)
@if($pinned = $renderer->pinned($sections))
    {{ $renderer->html($pinned, ['tenant' => $tenant, 'wishlistProductIds' => []]) }}
@endif
