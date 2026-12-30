@php $id = 'supplier-' . ($supplier?->id ?? 'new'); @endphp
@foreach([['name', 'Name', 'text', 255], ['email', 'Email', 'email', 255], ['phone', 'Phone', 'tel', 50]] as [$field, $label, $kind, $max])
    <div>
        <label for="{{ $id }}-{{ $field }}" class="block text-sm font-semibold text-ink">{{ $label }}</label>
        <input type="{{ $kind }}" name="{{ $field }}" id="{{ $id }}-{{ $field }}" @required($field === 'name') maxlength="{{ $max }}" autocomplete="off" value="{{ $supplier ? $supplier->$field : old($field) }}" class="{{ $input }}">
    </div>
@endforeach
<div>
    <label for="{{ $id }}-note" class="block text-sm font-semibold text-ink">Note</label>
    <textarea name="note" id="{{ $id }}-note" rows="2" maxlength="5000" class="{{ $input }}">{{ $supplier ? $supplier->note : old('note') }}</textarea>
</div>
