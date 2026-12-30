{{--
    A header or footer that the owner arranged in the page builder ($region,
    $sections from SectionRenderer::regions()). In the builder, $regionCanvas
    holds the draft's blocks instead.
--}}
@isset($regionCanvas[$region])
@foreach($regionCanvas[$region] as $html)
{!! $html !!}
@endforeach
<div data-builder-end>{{ __('Drag a block here, or click one in the Blocks panel to add it.') }}</div>
@else
@inject('renderer', \App\Services\Storefront\SectionRenderer::class)
@foreach($sections as $section)
{{ $renderer->html($section, ['tenant' => app('tenant'), 'region' => $region]) }}
@endforeach
@endisset
