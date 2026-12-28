{{--
    Trix rich-text editor bound to a hidden input. Expects $name and $value
    (HTML). The value is escaped into the attribute here and sanitized on the
    server when saved (App\Support\RichText). Images are inserted from the
    media library only (the toolbar's image button, resources/js/editor.js);
    dropped or pasted files are refused.
--}}
@once
    @vite('resources/js/editor.js')
    <style>
        trix-toolbar .trix-button-group--file-tools { display: none; }
        trix-toolbar .trix-button-row { flex-wrap: wrap; }
        /* Trix reads a heavier font weight as bold and would save every link as bold. */
        trix-editor.cms-editor a { font-weight: inherit; }
        trix-editor.cms-editor { min-height: 14rem; background: #fff; border-radius: 0.5rem; border-color: #e2e8f0; }
        trix-editor.cms-editor img { max-width: 100%; height: auto; }
    </style>
@endonce
@php($editorId = $id ?? $name)
<input type="hidden" id="{{ $editorId }}" name="{{ $name }}" value="{{ \App\Support\RichText::forEditor($value) }}">
<trix-editor input="{{ $editorId }}" class="cms-editor cms-content trix-content text-sm"></trix-editor>
