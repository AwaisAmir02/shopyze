{{-- The first thing the owner of a new store sees: three looks to start with. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Choose your look - {{ app('tenant')->name }}</title>
    @vite(['resources/css/portal.css', 'resources/js/app.js'])
    @foreach(collect($themes)->flatMap->fontUrls()->unique() as $url)
        <link href="{!! $url !!}" rel="stylesheet">
    @endforeach
</head>
<body class="min-h-screen bg-surface text-ink font-sans antialiased">
<main class="max-w-5xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-8">
    <div class="text-center space-y-2">
        @if(session('success'))<p class="text-sm font-medium text-emerald-700">{{ session('success') }}</p>@endif
        <h1 class="text-3xl font-bold tracking-tight">Choose your look</h1>
        <p class="text-sm text-muted">A start for {{ app('tenant')->name }}. You can change the theme, its colors and everything else at any time.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach($themes as $key => $storeTheme)
            <div class="bg-white border border-line rounded-2xl overflow-hidden flex flex-col">
                @include('client.themes.thumbnail')
                <div class="p-5 flex-1 flex flex-col gap-4">
                    <div class="flex-1">
                        <h2 class="font-bold">{{ $storeTheme->theme->name }}</h2>
                        <p class="text-sm text-muted mt-1">{{ $storeTheme->theme->description }}</p>
                    </div>
                    <form action="{{ route('client.setup.look.choose') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="theme" value="{{ $key }}">
                        <button type="submit" aria-label="Start with {{ $storeTheme->theme->name }}" class="w-full px-4 py-2.5 text-sm font-bold rounded-xl bg-accent hover:bg-accent-hover text-ink">Start with this</button>
                    </form>
                    <a href="{{ route('client.appearance.themes.preview', [$key, 'home']) }}" target="_blank" aria-label="See {{ $storeTheme->theme->name }} on your store" class="text-center text-xs font-semibold text-accent-text hover:text-ink">See it on your store ↗</a>
                </div>
            </div>
        @endforeach
    </div>

    <form action="{{ route('client.setup.look.choose') }}" method="POST" class="text-center">
        @csrf
        @method('PUT')
        <button type="submit" class="px-4 py-2 text-sm font-semibold text-muted hover:text-ink">Skip for now</button>
    </form>
</main>
</body>
</html>
