@extends('layouts.client')

@section('title', 'Blog')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Blog</h1>
            <p class="text-sm text-slate-500">Posts appear newest first at <span class="font-mono">/blog</span>. To link the blog from your header, add a custom link to <span class="font-mono">/blog</span> under Navigation.</p>
        </div>
        <a href="{{ route('client.posts.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors shrink-0">
            <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            New Post
        </a>
    </div>

    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase tracking-wider text-left">
                <tr>
                    <th class="px-6 py-3">Post</th>
                    <th class="px-6 py-3">Author</th>
                    <th class="px-6 py-3">Published</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($posts as $post)
                    <tr class="hover:bg-slate-50/50" data-post-id="{{ $post->id }}">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                @if($post->featured_image)
                                    <img src="{{ $post->featured_image }}" alt="" class="w-10 h-10 rounded object-cover bg-slate-100 shrink-0">
                                @endif
                                <div class="min-w-0">
                                    <a href="{{ route('client.posts.edit', $post) }}" class="font-semibold text-slate-900 hover:text-indigo-600">{{ $post->title }}</a>
                                    <span class="block text-xs text-slate-400 font-mono">/blog/{{ $post->slug }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-xs text-slate-600">{{ $post->authorName() ?? '—' }}</td>
                        <td class="px-6 py-4 text-xs text-slate-600">{{ $post->published_at?->format('j M Y') ?? '—' }}</td>
                        <td class="px-6 py-4">@include('client.pages._status-badge', ['page' => $post])</td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-end gap-2">
                                @if($post->isPublished())
                                    <a href="{{ route('storefront.blog.show', $post->slug) }}" target="_blank" class="px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-indigo-600">View</a>
                                @endif
                                <a href="{{ route('client.posts.edit', $post) }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">Edit</a>
                                <form action="{{ route('client.posts.status', $post) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $post->isPublished() ? 'draft' : 'published' }}">
                                    <button type="submit" class="px-3 py-1.5 border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-lg">
                                        {{ $post->isPublished() ? 'Unpublish' : 'Publish' }}
                                    </button>
                                </form>
                                <form action="{{ route('client.posts.destroy', $post) }}" method="POST" onsubmit="return confirm('Delete the post “{{ addslashes($post->title) }}”? This can’t be undone.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-12 text-center text-slate-400">No posts yet. Write your first one.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $posts->links() }}
</div>
@endsection
