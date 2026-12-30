@extends('layouts.client')

@section('title', $automation->exists ? 'Edit Automation' : 'Add an Automation')

@php
    use App\Mail\Marketing\CampaignEmail;
    use App\Models\Automation;
    $input = 'mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-accent-deep';
    $trigger = old('trigger', $automation->trigger);
    $on = old('_token') ? old('on') : $automation->isOn();
@endphp

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.automations.index') }}" class="text-xs font-semibold text-muted hover:text-ink">← Back to Automations</a>
        <h1 class="text-2xl font-bold text-ink mt-1">{{ $automation->exists ? 'Edit Automation' : 'Add an Automation' }}</h1>
    </div>
    <form action="{{ $automation->exists ? route('client.automations.update', $automation) : route('client.automations.store') }}" method="POST" class="group bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-6">
        @csrf
        @if($automation->exists) @method('PUT') @endif
        @include('client.partials.form-errors')
        <fieldset class="space-y-2">
            <legend class="text-sm font-semibold text-ink mb-1">When</legend>
            @foreach(Automation::TRIGGERS as $value => $label)
                <label class="flex items-center gap-2 text-sm text-ink"><input type="radio" name="trigger" value="{{ $value }}" @checked($trigger === $value) class="accent-accent-deep"> {{ $label }}</label>
            @endforeach
        </fieldset>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div>
                <label for="days" class="block text-sm font-semibold text-ink">After how many days</label>
                <input type="number" name="days" id="days" required min="1" max="{{ Automation::MAX_DAYS }}" value="{{ old('days', $automation->days) }}" class="{{ $input }}">
            </div>
            <div class="group-has-[input[value=customer\_created]:checked]:hidden">
                <label for="order_status" class="block text-sm font-semibold text-ink">Status of the order</label>
                <select name="order_status" id="order_status" class="{{ $input }}">
                    @foreach(\App\Models\Order::STATUSES as $status)
                        <option value="{{ $status }}" @selected(old('order_status', $automation->order_status) === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label for="subject" class="block text-sm font-semibold text-ink">Subject</label>
            <input type="text" name="subject" id="subject" required maxlength="150" value="{{ old('subject', $automation->subject) }}" class="{{ $input }}">
        </div>
        <div>
            <span class="block text-sm font-semibold text-ink mb-1">Email</span>
            @include('client.partials.rich-text-editor', ['name' => 'body', 'value' => old('body', $automation->body)])
            <p class="mt-1 text-xs text-muted">Write <code>{{ CampaignEmail::NAME }}</code> where the customer's name should go<span class="group-has-[input[value=customer\_created]:checked]:hidden">, and <code>{{ CampaignEmail::ORDER }}</code> for the order number</span>. The email gets your store's name on top and an unsubscribe link at the end. Who unsubscribed never gets it.</p>
        </div>
        <div>
            <label class="flex items-center gap-2 text-sm font-semibold text-ink"><input type="checkbox" name="on" value="1" @checked($on) class="accent-accent-deep"> Turned on</label>
            <p class="mt-1 text-xs text-muted">It counts from the moment you turn it on: orders and customers whose day has already passed don't get the email. Each order or customer gets it only once. If you change when it is sent, it counts from then.</p>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save</button>
        </div>
    </form>

    @if($automation->exists)
        <div class="bg-white border border-line rounded-2xl overflow-hidden">
            <p class="px-6 py-3 border-b border-line text-xs text-muted">Preview, as last saved. Subject: <strong class="text-ink break-words">{{ $subject }}</strong></p>
            <iframe title="Preview of the email" sandbox srcdoc="{{ $preview }}" class="w-full h-96 bg-white"></iframe>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form action="{{ route('client.automations.test', $automation) }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 bg-white border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface break-all">Send a test to {{ auth('client')->user()->email }}</button>
            </form>
            <form action="{{ route('client.automations.destroy', $automation) }}" method="POST" onsubmit="return confirm('Delete this automation?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-xs font-semibold text-rose-700 hover:text-rose-900">Delete automation</button>
            </form>
        </div>
    @endif
</div>
@endsection
