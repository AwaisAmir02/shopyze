@extends('layouts.client')

@section('title', 'Pages')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pages</h1>
            <p class="text-sm text-slate-500">Content pages on your storefront, such as About Us, policies and FAQs. Each page lives at <span class="font-mono">/pages/&lt;url&gt;</span>.</p>
        </div>
        <a href="{{ route('client.pages.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors shrink-0">
            <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add Page
        </a>
    </div>

    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase tracking-wider text-left">
                <tr>
                    <th class="px-6 py-3">Title</th>
                    <th class="px-6 py-3">URL</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($pages as $page)
                    <tr class="hover:bg-slate-50/50">
                        <td class="px-6 py-4">
                            <a href="{{ route('client.pages.edit', $page) }}" class="font-semibold text-slate-900 hover:text-indigo-600">{{ $page->title }}</a>
                            <span class="block text-xs text-slate-400">{{ $page->sections_count }} {{ \Illuminate\Support\Str::plural('section', $page->sections_count) }}</span>
                        </td>
                        <td class="px-6 py-4 font-mono text-xs text-slate-500">/pages/{{ $page->slug }}</td>
                        <td class="px-6 py-4">
                            @include('client.pages._status-badge', ['page' => $page])
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-end gap-2">
                                @if($page->isPublished())
                                    <a href="{{ route('storefront.page', $page->slug) }}" target="_blank" class="px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-indigo-600">View</a>
                                @endif
                                <a href="{{ route('client.pages.edit', $page) }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">Edit</a>
                                <form action="{{ route('client.pages.status', $page) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $page->isPublished() ? 'draft' : 'published' }}">
                                    <button type="submit" class="px-3 py-1.5 border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-lg">
                                        {{ $page->isPublished() ? 'Unpublish' : 'Publish' }}
                                    </button>
                                </form>
                                @unless($page->is_system)
                                    <form action="{{ route('client.pages.destroy', $page) }}" method="POST" onsubmit="return confirm('Delete the page “{{ addslashes($page->title) }}”? This can’t be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg">Delete</button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-12 text-center text-slate-400">No pages yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
