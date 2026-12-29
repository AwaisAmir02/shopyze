@extends('layouts.client')

@section('title', $campaign->exists ? 'Edit Campaign' : 'Write a Campaign')

@php
    $input = 'mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-accent-deep';
    $chosen = old('_token') ? old('customer_segment_id') : $campaign->customer_segment_id;
@endphp

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.campaigns.index') }}" class="text-xs font-semibold text-muted hover:text-ink">← Back to Campaigns</a>
        <h1 class="text-2xl font-bold text-ink mt-1">{{ $campaign->exists ? 'Edit Campaign' : 'Write a Campaign' }}</h1>
    </div>
    <form action="{{ $campaign->exists ? route('client.campaigns.update', $campaign) : route('client.campaigns.store') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-6">
        @csrf
        @if($campaign->exists) @method('PUT') @endif
        @include('client.partials.form-errors')
        <div>
            <label for="customer_segment_id" class="block text-sm font-semibold text-ink">Who gets it</label>
            <select name="customer_segment_id" id="customer_segment_id" class="{{ $input }}">
                @if($campaign->lostSegment())<option value="0" selected>Its segment was deleted. Choose again…</option>@endif
                <option value="" @selected(! $chosen)>All customers</option>
                @foreach($segments as $segment)
                    <option value="{{ $segment->id }}" @selected((int) $chosen === $segment->id)>{{ $segment->name }} ({{ $segment->filters()->describe() }})</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-muted">You save segments in the customers list. Who unsubscribed never gets it.</p>
        </div>
        <div>
            <label for="subject" class="block text-sm font-semibold text-ink">Subject</label>
            <input type="text" name="subject" id="subject" required maxlength="150" value="{{ old('subject', $campaign->subject) }}" class="{{ $input }}">
        </div>
        <div>
            <span class="block text-sm font-semibold text-ink mb-1">Email</span>
            @include('client.partials.rich-text-editor', ['name' => 'body', 'value' => old('body', $campaign->body)])
            <p class="mt-1 text-xs text-muted">Write <code>{{ \App\Mail\Marketing\CampaignEmail::NAME }}</code> where the customer's name should go. The email gets your store's name on top and an unsubscribe link at the end.</p>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save and preview</button>
        </div>
    </form>
</div>
@endsection
