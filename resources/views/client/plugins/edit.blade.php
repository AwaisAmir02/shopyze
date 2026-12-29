@extends('layouts.client')

@section('title', $plugin->name() . ' Settings')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.plugins.index') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-600 flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Plugins
        </a>
        <h1 class="text-2xl font-bold text-slate-900">{{ $plugin->name() }}</h1>
        <p class="text-sm text-slate-500">{{ $plugin->description() }}</p>
    </div>
    @include('client.plugins._tabs')
    <form action="{{ route('client.plugins.update', $plugin->key()) }}" method="POST" class="bg-white border border-slate-100 rounded-2xl shadow-sm p-6 space-y-5">
        @csrf
        @method('PUT')
        @include('client.partials.form-errors')
        @include($plugin->settingsView(), ['settings' => $settings])
        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm">Save</button>
        </div>
    </form>
</div>
@endsection
