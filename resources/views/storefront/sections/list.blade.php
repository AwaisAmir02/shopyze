{{--
    Renders resolved sections (App\Services\Storefront\SectionRenderer) in
    order. Shared by the homepage and CMS pages. Pinned sections (the hero) are
    skipped here: storefront.sections.pinned renders them in the 'hero' slot.
    Expects $sections, $tenant and (optionally) $wishlistProductIds.
--}}
@inject('renderer', \App\Services\Storefront\SectionRenderer::class)
@foreach($sections as $section)
    @continue($renderer->isPinned($section))
    {{ $renderer->html($section, ['tenant' => $tenant, 'wishlistProductIds' => $wishlistProductIds ?? []]) }}
@endforeach
