@extends('layouts.client')

@section('title', 'Search')

@section('content')
<div class="max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-ink">Search{{ $text !== '' ? ": {$text}" : '' }}</h1>
        <p class="text-sm text-muted">Orders, products and customers of your store.</p>
    </div>
    <div class="bg-white border border-line rounded-2xl overflow-hidden divide-y divide-line">
        @include('client.search.results')
    </div>
</div>
@endsection
