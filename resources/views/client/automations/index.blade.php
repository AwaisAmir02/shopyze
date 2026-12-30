@extends('layouts.client')

@section('title', 'Automations')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-ink">Automations</h1>
            <p class="text-sm text-muted">Emails and customer tags that take care of themselves, at once or some days after something happened. The ones with waiting days run once a day.</p>
        </div>
        <a href="{{ route('client.automations.create') }}" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-lg">Add an automation</a>
    </div>

    <div class="bg-white border border-line rounded-2xl divide-y divide-line">
        @forelse($automations as $automation)
            <div class="px-6 py-4 flex flex-wrap items-center gap-x-6 gap-y-3">
                <a href="{{ route('client.automations.edit', $automation) }}" class="flex-1 min-w-48 group">
                    <span class="block text-sm font-semibold text-ink break-words group-hover:underline">{{ $automation->name() }}</span>
                    <span class="block text-xs text-muted">{{ $automation->when() }} · {{ $automation->sends_email && $automation->add_tag ? "email and tag “{$automation->add_tag}”, done" : ($automation->sends_email ? 'sent' : 'done') }} {{ number_format($sent[$automation->id] ?? 0) }}×</span>
                </a>
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $automation->isOn() ? 'bg-emerald-50 text-emerald-700' : 'bg-surface text-muted' }}">{{ $automation->isOn() ? 'On' : 'Off' }}</span>
                <form action="{{ route('client.automations.toggle', $automation) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="on" value="{{ $automation->isOn() ? 0 : 1 }}">
                    <button type="submit" aria-label="Turn {{ $automation->isOn() ? 'off' : 'on' }}: {{ $automation->name() }}" class="px-3 py-1.5 border border-line text-ink text-xs font-semibold rounded-lg hover:bg-surface">Turn {{ $automation->isOn() ? 'off' : 'on' }}</button>
                </form>
            </div>
        @empty
            <p class="px-6 py-12 text-center text-sm text-muted">No automations yet.</p>
        @endforelse
    </div>
</div>
@endsection
