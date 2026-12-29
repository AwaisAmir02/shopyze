@extends('layouts.client')

@section('title', 'Redirects')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Redirects</h1>
        <p class="text-sm text-slate-500">Send visitors and search engines from an old address to a new one. When you change the URL of a category, page or blog post, a redirect is added for you.</p>
    </div>
    @include('client.plugins._tabs')

    <form action="{{ route('client.plugins.seo-tools.redirects.store') }}" method="POST" class="bg-white border border-slate-100 rounded-2xl shadow-sm p-6 space-y-4">
        @csrf
        <h2 class="text-base font-bold text-slate-900">Add a redirect</h2>
        @include('client.partials.form-errors')
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="from" class="block text-sm font-semibold text-slate-700">Old address</label>
                <input type="text" name="from" id="from" required maxlength="2048" value="{{ old('from', $from) }}" placeholder="/old-page" autocomplete="off" spellcheck="false" class="mt-1 w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                <p class="mt-1 text-xs text-slate-500">Used only while your store has no page at this address.</p>
            </div>
            <div>
                <label for="to" class="block text-sm font-semibold text-slate-700">New address</label>
                <input type="text" name="to" id="to" required maxlength="2048" value="{{ old('to') }}" placeholder="/category/shoes" autocomplete="off" spellcheck="false" class="mt-1 w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                <p class="mt-1 text-xs text-slate-500">A page of your store, or a full https:// address.</p>
            </div>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm">Add redirect</button>
        </div>
    </form>

    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center gap-3">
            <h2 class="flex-1 text-base font-bold text-slate-900">Your redirects</h2>
            <form action="{{ route('client.plugins.seo-tools.redirects.index') }}" method="GET" class="flex gap-2">
                <input type="search" name="q" value="{{ $search }}" aria-label="Search redirects" placeholder="Search" class="w-40 px-3 py-1.5 border border-slate-200 rounded-lg text-sm">
                <button type="submit" class="px-3 py-1.5 border border-slate-200 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-50">Search</button>
            </form>
        </div>
        <ul class="divide-y divide-slate-100">
            @forelse($redirects as $redirect)
                <li class="px-6 py-4 flex flex-wrap items-center gap-3">
                    <div class="flex-1 min-w-48 text-sm break-all">
                        <p class="font-semibold text-slate-900">{{ $redirect->from_path }}</p>
                        <p class="text-slate-500"><span aria-label="leads to">→</span> {{ $redirect->to_url }}</p>
                    </div>
                    @if($redirect->is_automatic)
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-semibold">Added for you</span>
                    @endif
                    <span class="text-xs text-slate-500">{{ $redirect->last_used_at ? 'Used ' . number_format($redirect->hits) . ' ' . Str::plural('time', $redirect->hits) . ', last ' . $redirect->last_used_at->diffForHumans() : 'Not used yet' }}</span>
                    <form action="{{ route('client.plugins.seo-tools.redirects.destroy', $redirect->id) }}" method="POST" onsubmit="return confirm('Delete this redirect? The old address will show “not found” again.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" aria-label="Delete the redirect from {{ $redirect->from_path }}" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg">Delete</button>
                    </form>
                </li>
            @empty
                <li class="p-10 text-center text-sm text-slate-500">{{ $search !== '' ? 'Nothing matches your search.' : 'No redirects yet.' }}</li>
            @endforelse
        </ul>
        @if($redirects->hasPages())
            <div class="px-6 py-4 border-t border-slate-100">{{ $redirects->links() }}</div>
        @endif
    </div>
</div>
@endsection
