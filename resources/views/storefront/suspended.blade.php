<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Store Unavailable - {{ $tenant->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --accent-color: {{ $tenant->accent_color ?? '#4f46e5' }};
            --accent-color-light: {{ $tenant->accent_color ?? '#4f46e5' }}15;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .bg-accent { background-color: var(--accent-color) !important; }
        .bg-accent-light { background-color: var(--accent-color-light) !important; }
        .text-accent { color: var(--accent-color) !important; }
    </style>
</head>
<body class="h-full flex items-center justify-center text-slate-800 antialiased px-4">

    <div class="max-w-md w-full text-center py-12">
        <!-- Store Logo / Icon -->
        <div class="flex justify-center mb-6">
            @if($tenant->logo_path)
                <img src="{{ $tenant->logo_path }}" alt="{{ $tenant->name }}" class="h-12 max-w-[200px] object-contain">
            @else
                <span class="p-3 bg-accent-light rounded-2xl text-accent">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                </span>
            @endif
        </div>

        <h1 class="text-lg font-extrabold text-slate-950 tracking-tight mb-2">{{ $tenant->name }}</h1>

        <div class="inline-flex items-center gap-1.5 px-3 py-1 mb-5 bg-rose-50 text-rose-700 text-xs font-bold rounded-full border border-rose-150">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            Store Temporarily Unavailable
        </div>

        <p class="text-sm text-slate-500 font-medium leading-relaxed mb-8">
            {{ $error ?? 'This store is currently unavailable. Please check back soon.' }}
        </p>

        <p class="text-xs text-slate-400 font-semibold">
            &copy; {{ date('Y') }} {{ $tenant->name }}. Powered by <span class="font-bold text-slate-500">GetShopyze</span>.
        </p>
    </div>

</body>
</html>
