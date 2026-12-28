{{--
    The hero, full-bleed in the layout's 'hero' slot. Only the first one shows.
    Expects $sections and $tenant, or $canvas in the page builder.
--}}
@isset($canvas)
    @foreach($canvas['pinned'] as $html)
        {!! $html !!}
    @endforeach
@else
@inject('renderer', \App\Services\Storefront\SectionRenderer::class)
@if($pinned = $renderer->pinned($sections))
    {{ $renderer->html($pinned, ['tenant' => $tenant, 'wishlistProductIds' => []]) }}
@endif
@endisset
