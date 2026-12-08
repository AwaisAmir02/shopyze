@extends('layouts.client')

@section('title', 'Edit Blog Post')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-start justify-between gap-4">
        <div>
            <a href="{{ route('client.posts.index') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-600 flex items-center gap-1.5 mb-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Back to Blog
            </a>
            <h1 class="text-2xl font-bold text-slate-900 flex items-center gap-3">{{ $post->title }} @include('client.pages._status-badge', ['page' => $post])</h1>
            <p class="text-xs text-slate-500 mt-1">
                By {{ $post->authorName() ?? 'a former team member' }}
                · {{ $post->published_at ? 'First published ' . $post->published_at->format('j M Y, H:i') : 'Not published yet' }}
            </p>
        </div>
        <a href="{{ route('storefront.blog.show', $post->slug) }}" target="_blank" class="shrink-0 mt-6 px-3 py-1.5 border border-slate-200 text-slate-700 text-xs font-semibold rounded-lg hover:bg-slate-50">
            {{ $post->isPublished() ? 'View post' : 'Preview draft' }} ↗
        </a>
    </div>

    <form action="{{ route('client.posts.update', $post) }}" method="POST" class="bg-white border border-slate-100 rounded-2xl shadow-sm p-6 sm:p-8 space-y-6">
        @csrf
        @method('PUT')
        @include('client.partials.form-errors')
        @include('client.posts._fields', ['post' => $post])
        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm">Save Post</button>
        </div>
    </form>

    <form action="{{ route('client.posts.destroy', $post) }}" method="POST" class="text-right" onsubmit="return confirm('Delete this post? This can’t be undone.')">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Delete this post</button>
    </form>
</div>
@endsection
