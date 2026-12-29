@extends('layouts.client')

@section('title', "Search appearance: {$name}")

@php
    $autoTitle = $subject->seoTitle();
    $autoDescription = (string) $subject->seoDescription();
    $title = $hasText ? (string) old('title', $meta->title) : '';
    $description = $hasText ? (string) old('description', $meta->description) : '';
    // As on the storefront: every title but the homepage's ends with the store's name.
    $suffix = $type === 'home' ? '' : ' - ' . app('tenant')->name;
@endphp

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.plugins.seo-tools.search-appearance.index', $type === 'home' ? [] : ['type' => $type]) }}" class="text-xs font-semibold text-slate-400 hover:text-slate-600 flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Search appearance
        </a>
        <h1 class="text-2xl font-bold text-slate-900 break-words">{{ $name }}</h1>
    </div>

    <form action="{{ route('client.plugins.seo-tools.search-appearance.update', [$type, $subject->getKey()]) }}" method="POST" class="bg-white border border-slate-100 rounded-2xl shadow-sm p-6 space-y-5"
        data-search-appearance data-auto-title="{{ $autoTitle }}" data-auto-description="{{ $autoDescription }}" data-title-suffix="{{ $suffix }}">
        @csrf
        @method('PUT')
        @include('client.partials.form-errors')

        <div>
            <p class="text-sm font-semibold text-slate-700">Preview in search results</p>
            <div class="mt-1 p-4 border border-slate-200 rounded-xl">
                <p class="text-xs text-slate-600 truncate">{{ preg_replace('#^https?://#', '', $address) }}</p>
                <p data-preview-title class="text-lg text-blue-800 truncate">{{ ($title ?: $autoTitle) . $suffix }}</p>
                <p data-preview-description class="text-sm text-slate-600 line-clamp-2 break-words">{{ $description ?: $autoDescription }}</p>
            </div>
            <p class="mt-1 text-xs text-slate-500">Search engines sometimes choose their own words instead.</p>
        </div>

        @if($hasText)
            <div>
                <label for="title" class="block text-sm font-semibold text-slate-700">Title</label>
                <input type="text" name="title" id="title" maxlength="255" value="{{ $title }}" placeholder="{{ $autoTitle }}" class="mt-1 w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                <p class="mt-1 text-xs text-slate-500">Up to about 60 letters usually fit. @if($suffix)Your store's name is added after it.@endif</p>
            </div>
            <div>
                <label for="description" class="block text-sm font-semibold text-slate-700">Description</label>
                <textarea name="description" id="description" rows="3" maxlength="320" placeholder="{{ $autoDescription }}" class="mt-1 w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">{{ $description }}</textarea>
                <p class="mt-1 text-xs text-slate-500">Up to about 155 letters usually fit. Leave a box empty to use the automatic text.</p>
            </div>
        @else
            <p class="text-sm text-slate-600">The title and description are set <a href="{{ $textUrl }}" class="font-semibold text-indigo-600 hover:text-indigo-800">where you edit this {{ $type === 'post' ? 'blog post' : $type }}</a>.</p>
        @endif

        <div>
            <label for="image" class="block text-sm font-semibold text-slate-700">Share image</label>
            @include('client.partials.media-field', ['name' => 'image', 'id' => 'image', 'value' => old('image', $meta->image), 'class' => 'mt-1', 'inputClass' => 'px-3 py-2 border border-slate-200 rounded-lg text-sm'])
            <p class="mt-1 text-xs text-slate-500">The picture shown when the link is shared, on WhatsApp or Facebook for example. A wide picture works best: 1200 × 630. Leave it empty to use the page's own image, or your default share image.</p>
        </div>

        <div>
            <input type="hidden" name="noindex" value="0">
            <label class="flex items-start gap-2 text-sm font-semibold text-slate-700">
                <input type="checkbox" name="noindex" value="1" @checked(old('noindex', $meta->noindex)) class="mt-0.5 rounded border-slate-300">
                Hide this page from search engines
            </label>
            <p class="mt-1 ml-6 text-xs text-slate-500">Shoppers can still open it. Search engines are asked not to list it, which can take them a few weeks.</p>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm">Save</button>
        </div>
    </form>
</div>
@if($hasText)
    @vite('resources/js/plugins/search-appearance.js')
@endif
@endsection
