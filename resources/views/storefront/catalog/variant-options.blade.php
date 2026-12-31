{{-- The text options of a product, for the form and the buy bar. --}}
@if($colorGroups->isNotEmpty())
    <option value="" data-adjustment="0" @selected($startVariant->isColor())>{{ $startVariant->isColor() ? __('Color chosen above') : __('Choose…') }}</option>
@endif
@foreach($textVariants as $v)
    <option value="{{ $v->id }}" data-adjustment="{{ $shift($v) }}" @selected($v->is($startVariant))>{{ $v->name }}: {{ $v->value . $adjust($v) }}</option>
@endforeach
