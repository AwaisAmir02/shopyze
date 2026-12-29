@extends('layouts.client')

@section('title', 'Store Settings')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-ink">Store Settings</h1>
        <p class="text-sm text-muted">Currency, delivery options, taxes and your store's addresses.</p>
    </div>

    <nav class="flex flex-wrap gap-2" aria-label="Settings">
        @foreach(\App\Http\Controllers\Client\SettingsController::SECTIONS as $key => $name)
            <a href="{{ route('client.settings.index', $key === 'general' ? [] : $key) }}" @if($key === $section) aria-current="page" @endif
                class="px-4 py-2 text-sm font-semibold rounded-xl border {{ $key === $section ? 'bg-ink border-ink text-white' : 'bg-white border-line text-ink hover:bg-surface' }}">{{ $name }}</a>
        @endforeach
    </nav>

    @include("client.settings.sections.{$section}")
</div>
@endsection
