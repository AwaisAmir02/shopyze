{{--
    An image URL input with a "Choose" button that opens the media library
    picker (resources/js/media-picker.js). Pasting a URL by hand still works.
    Params: $name, $value, optional $id, $placeholder, $class (wrapper), $inputClass.
--}}
<div data-media-field class="flex items-center gap-1.5 {{ $class ?? '' }}">
    <img data-media-preview src="{{ $value ?? '' }}" alt="" class="w-8 h-8 shrink-0 rounded object-cover bg-slate-100 border border-slate-200 {{ ($value ?? '') !== '' ? '' : 'hidden' }}" onerror="this.classList.add('hidden')">
    <input type="text" data-media-input name="{{ $name }}" @isset($id) id="{{ $id }}" @endisset value="{{ $value ?? '' }}" placeholder="{{ $placeholder ?? 'Image URL' }}"
        class="min-w-0 flex-1 {{ $inputClass ?? 'px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs' }}">
    <button type="button" data-media-pick class="shrink-0 px-2.5 py-1.5 border border-indigo-200 text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg text-xs font-semibold">Choose…</button>
</div>
