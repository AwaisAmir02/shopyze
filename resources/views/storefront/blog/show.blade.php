@extends('layouts.storefront')

{{-- Title, description, image, canonical, JSON-LD and noindex for previews: Storefront\BlogController via App\Services\Storefront\Seo. --}}

@section('content')
<div class="space-y-8">
    @if($isPreview)
        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold text-center">
            {{ __('Draft preview: only you can see this post. Publish it to make it visible to customers.') }}
        </div>
    @endif

    {{-- Full container width for the header and image; the text keeps a readable column. --}}
    <article class="w-full space-y-8" data-blog-post>
        <nav class="flex text-xs font-semibold text-slate-400 gap-2 items-center">
            <a href="{{ route('storefront.catalog.index') }}" class="hover:text-slate-600">{{ __('Home') }}</a>
            <span>/</span>
            <a href="{{ route('storefront.blog.index') }}" class="hover:text-slate-600">{{ __('Blog') }}</a>
        </nav>

        <header class="max-w-3xl mx-auto text-center space-y-3">
            <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight">{{ $post->title }}</h1>
            <p class="text-sm text-slate-500" data-byline>
                @if($post->published_at)
                    <time datetime="{{ $post->published_at->toIso8601String() }}">{{ \App\Support\StoreTime::shown($post->published_at, 'j F Y') }}</time>
                @endif
                @if($post->authorName())
                    · {{ __('By :author', ['author' => $post->authorName()]) }}
                @endif
            </p>
        </header>

        @if($post->featured_image)
            <img src="{{ $post->featured_image }}" alt="" class="w-full max-h-[32rem] object-cover rounded-3xl bg-slate-100">
        @endif

        <div class="max-w-3xl mx-auto bg-white border border-slate-100 rounded-3xl p-8 sm:p-10 shadow-sm">
            <div class="cms-content">{!! $body !!}</div>
        </div>

        <div class="max-w-3xl mx-auto">
            <a href="{{ route('storefront.blog.index') }}" class="text-sm font-bold text-accent hover:underline">{{ __('← All posts') }}</a>
        </div>
    </article>
</div>
@endsection
