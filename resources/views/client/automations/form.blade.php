@extends('layouts.client')

@section('title', $automation->exists ? 'Edit Automation' : 'Add an Automation')

@php
    use App\Mail\Marketing\CampaignEmail;
    use App\Models\Automation;
    $input = 'mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-accent-deep';
    $trigger = old('trigger', $automation->trigger);
    $on = old('_token') ? old('on') : $automation->isOn();
    $timing = old('timing', $automation->days ? 'later' : 'now');
    $actions = old('_token') ? (array) old('actions', []) : array_keys(array_filter(['email' => $automation->sends_email, 'tag' => $automation->add_tag !== null]));
    $aboutOrders = $trigger !== Automation::CUSTOMER;
    $orders = Automation::PLACED . ',' . Automation::ORDER;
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
        <div data-show-when="trigger={{ Automation::ORDER }}" @if($trigger !== Automation::ORDER) hidden @endif class="sm:w-1/2">
            <label for="order_status" class="block text-sm font-semibold text-ink">Status of the order</label>
            <select name="order_status" id="order_status" class="{{ $input }}">
                @foreach(\App\Models\Order::STATUSES as $status)
                    <option value="{{ $status }}" @selected(old('order_status', $automation->order_status) === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>
        <fieldset class="space-y-2">
            <legend class="text-sm font-semibold text-ink mb-1">How soon</legend>
            <label class="flex items-center gap-2 text-sm text-ink"><input type="radio" name="timing" value="now" @checked($timing === 'now') class="accent-accent-deep"> At once</label>
            <label class="flex items-center gap-2 text-sm text-ink"><input type="radio" name="timing" value="later" @checked($timing !== 'now') class="accent-accent-deep"> Some days later</label>
            <div data-show-when="timing=later" @if($timing === 'now') hidden @endif class="sm:w-1/2 pt-1">
                <label for="days" class="block text-sm font-semibold text-ink">After how many days</label>
                <input type="number" name="days" id="days" required min="1" max="{{ Automation::MAX_DAYS }}" value="{{ old('days', $automation->days ?: 7) }}" class="{{ $input }}">
            </div>
        </fieldset>
        <fieldset>
            <legend class="text-sm font-semibold text-ink">Only if</legend>
            <p class="text-xs text-muted">Leave both empty for everyone. With both filled in, both have to be true.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mt-3">
                <div data-show-when="trigger={{ $orders }}" @if(! $aboutOrders) hidden @endif>
                    <label for="min_total" class="block text-sm text-ink">The order total is at least ({{ \App\Support\Currency::current() }})</label>
                    <input type="number" name="min_total" id="min_total" min="0.01" step="0.01" value="{{ old('min_total', $automation->min_total) }}" class="{{ $input }}">
                </div>
                <div>
                    <label for="customer_tag" class="block text-sm text-ink">The customer has the tag</label>
                    <input type="text" name="customer_tag" id="customer_tag" maxlength="40" list="customer-tags" value="{{ old('customer_tag', $automation->customer_tag) }}" class="{{ $input }}">
                </div>
            </div>
            <datalist id="customer-tags">@foreach($tags as $tag)<option value="{{ $tag }}"></option>@endforeach</datalist>
        </fieldset>
        <fieldset class="space-y-4">
            <legend class="text-sm font-semibold text-ink mb-1">What it does</legend>
            {{-- So that a form with nothing ticked says so. --}}
            <input type="hidden" name="actions" value="">
            <div>
                <label class="flex items-center gap-2 text-sm text-ink"><input type="checkbox" name="actions[]" value="tag" @checked(in_array('tag', $actions, true)) class="peer accent-accent-deep"> Tag the customer</label>
                <div class="hidden sm:w-1/2 pt-2 [label:has(:checked)+&]:block">
                    <label for="add_tag" class="sr-only">The tag they get</label>
                    <input type="text" name="add_tag" id="add_tag" maxlength="40" list="customer-tags" placeholder="For example: big spender" value="{{ old('add_tag', $automation->add_tag) }}" class="{{ $input }}">
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm text-ink"><input type="checkbox" name="actions[]" value="email" id="sends-email" @checked(in_array('email', $actions, true)) class="accent-accent-deep"> Send an email</label>
        </fieldset>
        <div class="space-y-6 group-has-[#sends-email:not(:checked)]:hidden">
            <div>
                <label for="subject" class="block text-sm font-semibold text-ink">Subject</label>
                <input type="text" name="subject" id="subject" maxlength="150" value="{{ old('subject', $automation->subject) }}" class="{{ $input }}">
            </div>
            <div>
                <span class="block text-sm font-semibold text-ink mb-1">Email</span>
                @include('client.partials.rich-text-editor', ['name' => 'body', 'value' => old('body', $automation->body)])
                <p class="mt-1 text-xs text-muted">Write <code>{{ CampaignEmail::NAME }}</code> where the customer's name should go<span data-show-when="trigger={{ $orders }}" @if(! $aboutOrders) hidden @endif>, and <code>{{ CampaignEmail::ORDER }}</code> for the order number</span>. The email gets your store's name on top and an unsubscribe link at the end. Who unsubscribed never gets it.</p>
            </div>
        </div>
        <div>
            <label class="flex items-center gap-2 text-sm font-semibold text-ink"><input type="checkbox" name="on" value="1" @checked($on) class="accent-accent-deep"> Turned on</label>
            <p class="mt-1 text-xs text-muted">It counts from the moment you turn it on: orders and customers whose day has already passed are left out. It is done only once for each order or customer. If you change when, for whom or what it does, it counts from then.</p>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save</button>
        </div>
    </form>

    @if($automation->exists)
        @if($automation->sends_email)
        <div class="bg-white border border-line rounded-2xl overflow-hidden">
            <p class="px-6 py-3 border-b border-line text-xs text-muted">Preview, as last saved. Subject: <strong class="text-ink break-words">{{ $subject }}</strong></p>
            <iframe title="Preview of the email" sandbox srcdoc="{{ $preview }}" class="w-full h-96 bg-white"></iframe>
        </div>
        @endif
        <div class="flex flex-wrap items-center justify-between gap-3">
            @if($automation->sends_email)
            <form action="{{ route('client.automations.test', $automation) }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 bg-white border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface break-all">Send a test to {{ auth('client')->user()->email }}</button>
            </form>
            @endif
            <form action="{{ route('client.automations.destroy', $automation) }}" method="POST" onsubmit="return confirm('Delete this automation?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-xs font-semibold text-rose-700 hover:text-rose-900">Delete automation</button>
            </form>
        </div>
    @endif
</div>
@endsection
