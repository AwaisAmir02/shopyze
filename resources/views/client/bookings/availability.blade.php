@extends('layouts.client')

@section('title', 'Opening Hours')

@php
    $time = 'px-2 py-1.5 border border-field rounded-lg text-sm bg-white';
    $rows = is_array(old('rows')) ? old('rows') : $timeOff;
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.bookings.index') }}" class="text-xs font-semibold text-muted hover:text-ink">← Back to Bookings</a>
        <h1 class="text-2xl font-bold text-ink mt-1">Opening Hours</h1>
        <p class="text-sm text-muted">When each person takes appointments. Choose who does a service on the page of the product.</p>
    </div>
    @include('client.partials.form-errors')

    <form action="{{ route('client.availability.timezone') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 flex flex-wrap items-end gap-3">
        @csrf
        @method('PUT')
        <div class="flex-1 min-w-56">
            <label for="timezone" class="block text-sm font-semibold text-ink">Time zone of your store</label>
            <select name="timezone" id="timezone" class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white">
                @foreach(timezone_identifiers_list() as $zone)<option @selected($zone === \App\Support\StoreTime::zone())>{{ $zone }}</option>@endforeach
            </select>
        </div>
        <button type="submit" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Save time zone</button>
        <p class="w-full text-xs text-muted">It is {{ \App\Support\StoreTime::format(now(), null, 'g:i A') }} there now.</p>
    </form>

    @if($people->count() > 1)
        <nav class="flex flex-wrap gap-2" aria-label="People">
            @foreach($people as $one)
                <a href="{{ route('client.availability.edit', ['person' => $one->id]) }}" @if($one->is($person)) aria-current="page" @endif
                    class="px-4 py-2 text-sm font-semibold rounded-xl border {{ $one->is($person) ? 'bg-ink border-ink text-white' : 'bg-white border-line text-ink hover:bg-surface' }}">{{ $one->name }}</a>
            @endforeach
        </nav>
    @endif

    <form action="{{ route('client.availability.hours', $person) }}" method="POST" class="bg-white border border-line rounded-2xl p-6 space-y-4">
        @csrf
        @method('PUT')
        <div>
            <h2 class="font-bold text-ink">Week of {{ $person->name }}</h2>
            <p class="text-xs text-muted">Two times a day, so there can be a break in between. Leave a day empty when it is closed.</p>
        </div>
        <div class="divide-y divide-line">
            @foreach(\App\Models\StaffHours::WEEKDAYS as $day => $name)
                <div class="py-3 flex flex-wrap items-center gap-x-6 gap-y-2">
                    <span class="w-24 text-sm font-semibold text-ink">{{ $name }}</span>
                    @for($i = 0; $i < \App\Http\Controllers\Client\AvailabilityController::PARTS; $i++)
                        <span class="flex items-center gap-2 text-sm text-muted">
                            @foreach(['from' => 'from', 'to' => 'to'] as $end => $word)
                                @if($end === 'to')–@endif
                                <input type="time" name="hours[{{ $day }}][{{ $i }}][{{ $end }}]" aria-label="{{ $name }} {{ $i ? 'second time' : 'first time' }} {{ $word }}" value="{{ old("hours.{$day}.{$i}.{$end}", $hours[$day][$i][$end] ?? '') }}" class="{{ $time }}">
                            @endforeach
                        </span>
                    @endfor
                </div>
            @endforeach
        </div>
        <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save hours</button>
    </form>

    <form action="{{ route('client.availability.time-off', $person) }}" method="POST" data-rows class="bg-white border border-line rounded-2xl p-6 space-y-4">
        @csrf
        @method('PUT')
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="font-bold text-ink">Days off of {{ $person->name }}</h2>
                <p class="text-xs text-muted">Holidays and vacations: nobody can book on these days.</p>
            </div>
            <button type="button" data-rows-add class="shrink-0 px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg">Add days</button>
        </div>
        <div data-rows-list class="space-y-3">
            @foreach($rows as $i => $row)
                @include('client.bookings.time-off-row')
            @endforeach
        </div>
        <p data-rows-empty class="py-4 text-center text-muted text-sm {{ $rows ? 'hidden' : '' }}">No days off.</p>
        <template>@include('client.bookings.time-off-row', ['i' => '__i__', 'row' => []])</template>
        <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save days off</button>
    </form>
</div>
@endsection
