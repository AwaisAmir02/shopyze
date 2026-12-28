{{-- A block on the builder canvas (App\Services\Builder\Canvas). Selected, dragged and replaced by resources/js/builder. --}}
<div data-builder-block="{{ $block['uid'] }}" data-label="{{ $label }}" @if($pinned) data-pinned @else draggable="true" @endif @unless($block['is_enabled']) data-hidden @endunless>
    @if($html !== '')
        {!! $html !!}
    @else
        <div data-builder-placeholder><strong>{{ $label }}</strong>{{ $note }}</div>
    @endif
</div>
