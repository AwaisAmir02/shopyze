{{--
    One settings field. $field is an entry of Block::fields(), $name the form
    name ("config[limit]"), $value its current value, $categories the store's
    categories. A repeater includes this view again for its rows' fields.
--}}
@php
    $id = 'f-' . trim(preg_replace('/[^A-Za-z0-9_]+/', '-', $name), '-');
    $control = 'block w-full px-2.5 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500';
@endphp
@if($field['type'] === 'repeater')
    <fieldset data-repeater data-field="{{ $name }}" class="space-y-2">
        <legend class="text-xs font-semibold text-slate-700">{{ $field['label'] }}</legend>
        <div data-repeater-rows class="space-y-2">
            @foreach($value ?? [] as $i => $row)
                @include('client.builder.repeater-row', ['index' => $i, 'row' => $row])
            @endforeach
        </div>
        <template data-repeater-template>
            @include('client.builder.repeater-row', ['index' => '__i__', 'row' => []])
        </template>
        <button type="button" data-repeater-add class="w-full py-2 rounded-lg border border-dashed border-slate-300 text-xs font-semibold text-indigo-600 hover:bg-indigo-50">+ Add {{ strtolower($field['item']) }}</button>
    </fieldset>
@else
    <div data-field="{{ $name }}" class="space-y-1">
        <label for="{{ $id }}" class="block text-xs font-semibold text-slate-700">{{ $field['label'] }}</label>
        @switch($field['type'])
            @case('richtext')
                @include('client.partials.rich-text-editor', ['id' => $id, 'name' => $name, 'value' => $value])
                @break
            @case('image')
                @include('client.partials.media-field', ['id' => $id, 'name' => $name, 'value' => $value ?? '', 'placeholder' => 'Choose or paste a link', 'class' => '', 'inputClass' => $control])
                @break
            @case('textarea')
                <textarea id="{{ $id }}" name="{{ $name }}" rows="3" class="{{ $control }}">{{ $value }}</textarea>
                @break
            @case('select')
                <select id="{{ $id }}" name="{{ $name }}" class="{{ $control }}">
                    @foreach($field['options'] as $option => $label)
                        <option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $label }}</option>
                    @endforeach
                </select>
                @break
            @case('category')
                <select id="{{ $id }}" name="{{ $name }}" class="{{ $control }}">
                    <option value="">Choose a category</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) $value === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @break
            @case('color')
                <div data-color class="flex items-center gap-2">
                    <input type="color" data-color-swatch value="{{ $value ?: '#ffffff' }}" aria-label="Pick: {{ $field['label'] }}" class="w-9 h-9 shrink-0 p-0.5 border border-slate-200 rounded-lg cursor-pointer">
                    <input type="text" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" placeholder="Default" maxlength="7" class="{{ $control }}">
                    <button type="button" data-color-clear class="shrink-0 text-xs font-semibold text-slate-500 hover:text-slate-800">Clear</button>
                </div>
                @break
            @case('number')
                <input type="number" id="{{ $id }}" name="{{ $name }}" value="{{ $value ?? $field['default'] ?? '' }}" min="{{ $field['min'] ?? '' }}" max="{{ $field['max'] ?? '' }}" class="{{ $control }}">
                @break
            @default
                <input type="text" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" @if($field['type'] === 'url') inputmode="url" placeholder="/pages/about or https://…" @endif class="{{ $control }}">
        @endswitch
        @isset($field['help'])
            <p class="text-[11px] text-slate-400">{{ $field['help'] }}</p>
        @endisset
    </div>
@endif
