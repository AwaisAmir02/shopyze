@extends('layouts.client')

@section('title', 'New Blog Post')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.posts.index') }}" class="text-xs font-semibold text-muted hover:text-muted flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Blog
        </a>
        <h1 class="text-2xl font-bold text-ink">New Blog Post</h1>
    </div>

    <form action="{{ route('client.posts.store') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-6">
        @csrf
        @include('client.partials.form-errors')
        @include('client.posts._fields', ['post' => $post])
        <div class="pt-6 border-t border-line flex items-center justify-end gap-3">
            <a href="{{ route('client.posts.index') }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Cancel</a>
            <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save Post</button>
        </div>
    </form>
</div>
@endsection
