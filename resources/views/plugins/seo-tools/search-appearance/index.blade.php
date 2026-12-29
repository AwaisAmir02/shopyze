@extends('layouts.client')

@section('title', 'Search appearance')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-ink">Search appearance</h1>
        <p class="text-sm text-muted">Choose how a page looks in search results and when its link is shared. Pages you don't change keep their automatic title, description and image.</p>
    </div>
    @include('client.plugins._tabs')

    <ul class="bg-white border border-line rounded-2xl">
        @include('plugins.seo-tools.search-appearance._row', ['type' => 'home', 'subject' => $home, 'name' => 'Homepage', 'meta' => $homeMeta])
    </ul>

    <div class="bg-white border border-line rounded-2xl">
        <div class="px-6 py-4 border-b border-line flex flex-wrap items-center gap-3">
            <div class="flex flex-wrap gap-1 flex-1">
                @foreach($tabs as $key => $label)
                    <a href="{{ route('client.plugins.seo-tools.search-appearance.index', ['type' => $key]) }}" @if($key === $type) aria-current="true" @endif class="px-3 py-1.5 rounded-lg text-sm font-semibold {{ $key === $type ? 'bg-accent-soft text-accent-text' : 'text-muted hover:bg-surface' }}">{{ $label }}</a>
                @endforeach
            </div>
            <form action="{{ route('client.plugins.seo-tools.search-appearance.index') }}" method="GET" class="flex gap-2">
                <input type="hidden" name="type" value="{{ $type }}">
                <input type="search" name="q" value="{{ $search }}" aria-label="Search {{ strtolower($tabs[$type]) }}" placeholder="Search" class="w-40 px-3 py-1.5 border border-field rounded-lg text-sm">
                <button type="submit" class="px-3 py-1.5 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Search</button>
            </form>
        </div>
        <ul class="divide-y divide-line">
            @forelse($subjects as $subject)
                @include('plugins.seo-tools.search-appearance._row', ['name' => $subject->$column, 'meta' => $meta->get($subject->id)])
            @empty
                <li class="p-10 text-center text-sm text-muted">{{ $search !== '' ? 'Nothing matches your search.' : 'Nothing here yet.' }}</li>
            @endforelse
        </ul>
        @if($subjects->hasPages())
            <div class="px-6 py-4 border-t border-line">{{ $subjects->links() }}</div>
        @endif
    </div>
</div>
@endsection
