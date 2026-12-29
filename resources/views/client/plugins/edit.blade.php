@extends('layouts.client')

@section('title', $plugin->name() . ' Settings')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.plugins.index') }}" class="text-xs font-semibold text-muted hover:text-muted flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Plugins
        </a>
        <h1 class="text-2xl font-bold text-ink">{{ $plugin->name() }}</h1>
        <p class="text-sm text-muted">{{ $plugin->description() }}</p>
    </div>
    @include('client.plugins._tabs')
    <form action="{{ route('client.plugins.update', $plugin->key()) }}" method="POST" class="bg-white border border-line rounded-2xl p-6 space-y-5">
        @csrf
        @method('PUT')
        @include('client.partials.form-errors')
        @include($plugin->settingsView(), ['settings' => $settings])
        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save</button>
        </div>
    </form>
</div>
@endsection
