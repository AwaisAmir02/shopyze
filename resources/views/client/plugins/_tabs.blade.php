{{-- The plugin's screens and its settings. Shown only when it has screens of its own. --}}
@if($plugin->screens())
    <nav class="flex flex-wrap gap-2" aria-label="{{ $plugin->name() }}">
        @foreach($plugin->screens() as $route => $label)
            @php $active = request()->routeIs(\Illuminate\Support\Str::beforeLast($route, '.') . '.*'); @endphp
            <a href="{{ route($route) }}" @if($active) aria-current="page" @endif class="px-4 py-2 text-sm font-semibold rounded-lg border {{ $active ? 'bg-slate-900 border-slate-900 text-white' : 'border-slate-200 text-slate-700 hover:bg-white' }}">{{ $label }}</a>
        @endforeach
        @if($plugin->settingsView())
            @php $active = request()->routeIs('client.plugins.edit'); @endphp
            <a href="{{ route('client.plugins.edit', $plugin->key()) }}" @if($active) aria-current="page" @endif class="px-4 py-2 text-sm font-semibold rounded-lg border {{ $active ? 'bg-slate-900 border-slate-900 text-white' : 'border-slate-200 text-slate-700 hover:bg-white' }}">Settings</a>
        @endif
    </nav>
@endif
