@extends('layouts.client')

@section('title', 'Broken links')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Broken links</h1>
        <p class="text-sm text-slate-500">Addresses that visitors tried to open on your store but that have no page, most used first. Create a redirect to send them to the right place. Nothing about the visitors themselves is saved.</p>
    </div>
    @include('client.plugins._tabs')

    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm">
        <ul class="divide-y divide-slate-100">
            @forelse($links as $link)
                <li class="px-6 py-4 flex flex-wrap items-center gap-3">
                    <div class="flex-1 min-w-48">
                        <p class="text-sm font-semibold text-slate-900 break-all">{{ $link->path }}</p>
                        <p class="text-xs text-slate-500">Opened {{ number_format($link->hits) }} {{ Str::plural('time', $link->hits) }}, last {{ $link->last_seen_at->diffForHumans() }}</p>
                    </div>
                    <a href="{{ route('client.plugins.seo-tools.redirects.index', ['from' => $link->path]) }}" aria-label="Create a redirect from {{ $link->path }}" class="px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold rounded-lg">Create redirect</a>
                    <form action="{{ route('client.plugins.seo-tools.broken-links.destroy', $link->id) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" aria-label="Remove {{ $link->path }} from the list" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">Remove</button>
                    </form>
                </li>
            @empty
                <li class="p-10 text-center text-sm text-slate-500">No broken links found since you turned SEO Tools on.</li>
            @endforelse
        </ul>
        @if($links->isNotEmpty())
            <div class="px-6 py-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div>{{ $links->links() }}</div>
                <form action="{{ route('client.plugins.seo-tools.broken-links.clear') }}" method="POST" onsubmit="return confirm('Remove every address from this list?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 border border-slate-200 text-slate-700 text-xs font-semibold rounded-lg hover:bg-slate-50">Clear list</button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
