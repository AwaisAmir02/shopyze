{{--
    Trix rich-text editor bound to a hidden input. Expects $name and $value
    (HTML). The value is escaped into the attribute here and sanitized on the
    server when saved (App\Support\RichText); attachments are disabled.
--}}
@once
    @vite('resources/js/editor.js')
    <style>
        trix-toolbar .trix-button-group--file-tools { display: none; }
        trix-editor.cms-editor { min-height: 14rem; background: #fff; border-radius: 0.5rem; border-color: #e2e8f0; }
    </style>
@endonce
@php($editorId = $id ?? $name)
<input type="hidden" id="{{ $editorId }}" name="{{ $name }}" value="{{ $value }}">
<trix-editor input="{{ $editorId }}" class="cms-editor cms-content trix-content text-sm"></trix-editor>
