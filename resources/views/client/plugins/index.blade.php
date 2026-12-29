@extends('layouts.client')

@section('title', 'Plugins')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    @if(session('info'))
        <p class="p-4 bg-amber-50 border-l-4 border-amber-500 rounded-md text-sm font-medium text-amber-800">{{ session('info') }}</p>
    @endif
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Plugins</h1>
        <p class="text-sm text-slate-500">Extra features for your store. Turn on only the ones you need. Turning one off keeps its settings.</p>
    </div>

    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm divide-y divide-slate-100">
        @foreach($plugins as $plugin)
            @php
                $on = $store->isOn($plugin);
                $listing = $locked[$plugin->key()] ?? null;
            @endphp
            <div class="p-6 space-y-4">
                <div class="flex items-start gap-4 {{ $listing ? 'flex-col sm:flex-row' : '' }}">
                    <div class="flex-1 min-w-0">
                        <h2 class="text-base font-bold text-slate-900">{{ $plugin->name() }}</h2>
                        <p class="text-sm text-slate-500">{{ $plugin->description() }}</p>
                    </div>
                    @if($listing)
                        <form action="{{ route('client.plugins.buy', $plugin->key()) }}" method="POST" class="shrink-0" data-plugin-buy="{{ $plugin->key() }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 text-sm font-semibold rounded-lg bg-slate-900 hover:bg-slate-700 text-white">Buy for {{ $listing->formattedPrice() }}</button>
                        </form>
                    @else
                        <form action="{{ route('client.plugins.toggle', $plugin->key()) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="on" value="{{ $on ? 0 : 1 }}">
                            <button type="submit" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" aria-label="{{ $plugin->name() }}" class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                                <span class="w-11 h-6 p-0.5 rounded-full flex transition-colors {{ $on ? 'bg-indigo-600 justify-end' : 'bg-slate-300' }}"><span class="w-5 h-5 rounded-full bg-white shadow-sm"></span></span>
                                <span class="w-6 text-left">{{ $on ? 'On' : 'Off' }}</span>
                            </button>
                        </form>
                    @endif
                </div>
                @if($on && ($plugin->screens() || $plugin->settingsView()))
                    <div class="flex flex-wrap gap-2">
                        @foreach($plugin->screens() as $route => $label)
                            <a href="{{ route($route) }}" class="px-4 py-2 border border-slate-200 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-50">{{ $label }}</a>
                        @endforeach
                        @if($plugin->settingsView())
                            <a href="{{ route('client.plugins.edit', $plugin->key()) }}" class="px-4 py-2 border border-slate-200 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-50">Settings</a>
                        @endif
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    @include('client.partials.purchase-history', ['product' => 'Plugin'])
</div>
@endsection
