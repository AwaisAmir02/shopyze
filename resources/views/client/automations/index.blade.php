@extends('layouts.client')

@section('title', 'Automations')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-ink">Automations</h1>
            <p class="text-sm text-muted">Emails that go out by themselves, for example to ask for a review a week after an order was completed. They are sent once a day.</p>
        </div>
        <a href="{{ route('client.automations.create') }}" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-lg">Add an automation</a>
    </div>

    <div class="bg-white border border-line rounded-2xl divide-y divide-line">
        @forelse($automations as $automation)
            <div class="px-6 py-4 flex flex-wrap items-center gap-x-6 gap-y-3">
                <a href="{{ route('client.automations.edit', $automation) }}" class="flex-1 min-w-48 group">
                    <span class="block text-sm font-semibold text-ink break-words group-hover:underline">{{ $automation->subject }}</span>
                    <span class="block text-xs text-muted">{{ $automation->when() }} · sent {{ number_format($sent[$automation->id] ?? 0) }}×</span>
                </a>
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $automation->isOn() ? 'bg-emerald-50 text-emerald-700' : 'bg-surface text-muted' }}">{{ $automation->isOn() ? 'On' : 'Off' }}</span>
                <form action="{{ route('client.automations.toggle', $automation) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="on" value="{{ $automation->isOn() ? 0 : 1 }}">
                    <button type="submit" aria-label="Turn {{ $automation->isOn() ? 'off' : 'on' }}: {{ $automation->subject }}" class="px-3 py-1.5 border border-line text-ink text-xs font-semibold rounded-lg hover:bg-surface">Turn {{ $automation->isOn() ? 'off' : 'on' }}</button>
                </form>
            </div>
        @empty
            <p class="px-6 py-12 text-center text-sm text-muted">No automations yet.</p>
        @endforelse
    </div>
</div>
@endsection
