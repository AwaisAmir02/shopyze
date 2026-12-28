{{-- The two halves of the Themes screen --}}
<nav class="flex gap-6 border-b border-slate-200 text-sm font-semibold" aria-label="Themes">
    @foreach(['admin.themes.index' => 'Prices', 'admin.themes.sales' => 'Sales'] as $route => $label)
        <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif
            class="-mb-px pb-3 border-b-2 {{ request()->routeIs($route) ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500 hover:text-slate-800' }}">{{ $label }}</a>
    @endforeach
</nav>
