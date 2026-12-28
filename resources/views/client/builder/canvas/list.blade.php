{{-- The draft's blocks on the builder canvas, in place of storefront.sections.list. --}}
@push('head')
    @vite('resources/css/builder-canvas.css')
@endpush
@foreach($canvas['blocks'] as $html)
    {!! $html !!}
@endforeach
<div data-builder-end>
    Drag a block here, or click one in the Blocks panel to add it.
    @if($canvas['showsFallback'])
        <br>While the homepage has no visible blocks, your store shows its newest products instead.
    @endif
</div>
