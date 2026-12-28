{{-- The store's theme: its fonts, and its colors as CSS variables. $theme is set in AppServiceProvider. --}}
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @foreach($theme->fontUrls() as $url)
    <link href="{!! $url !!}" rel="stylesheet">
    @endforeach
    <style>
        :root {
            --accent-color: {{ $theme->color('accent_color') }};
            --accent-color-hover: {{ $theme->color('accent_color') }}ee;
            --accent-color-light: {{ $theme->color('accent_color') }}15;

            /* Full theme palette (Phase 4) - independent of --accent-color above,
               which existing components already depend on and keep using as-is. */
            --brand-primary: {{ $theme->color('primary_color') }};
            --brand-bg: {{ $theme->color('background_color') }};
            --brand-button: {{ $theme->color('button_color') }};
            --brand-button-text: {{ $theme->color('button_text_color') }};
            --brand-text: {{ $theme->color('text_color') }};
            {{ $theme->variables() }}
        }
        body { font-family: {{ $theme->fontFamily() }}; }
        .bg-accent { background-color: var(--accent-color) !important; }
        .hover\:bg-accent-hover:hover { background-color: var(--accent-color-hover) !important; }
        .text-accent { color: var(--accent-color) !important; }
        .border-accent { border-color: var(--accent-color) !important; }
        .bg-accent-light { background-color: var(--accent-color-light) !important; }
        .bg-brand-primary { background-color: var(--brand-primary) !important; }
        .text-brand-primary { color: var(--brand-primary) !important; }
        .bg-brand-button { background-color: var(--brand-button) !important; }
        .text-brand-button-text { color: var(--brand-button-text) !important; }
        .text-brand-text { color: var(--brand-text) !important; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        details > summary { list-style: none; }
        details > summary::-webkit-details-marker { display: none; }
        @keyframes marquee-scroll { from { transform: translateX(0); } to { transform: translateX(-50%); } }
        .marquee-track { animation: marquee-scroll 22s linear infinite; }
        @media (prefers-reduced-motion: reduce) { .marquee-track { animation: none; } }
    </style>
