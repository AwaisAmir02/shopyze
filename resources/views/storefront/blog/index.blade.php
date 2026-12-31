@extends('layouts.storefront')

{{-- Title, description, canonical: Storefront\BlogController via App\Services\Storefront\Seo. --}}

@section('content')
<div class="space-y-8" data-blog-index>
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">{{ __('Blog') }}</h1>
        <p class="text-sm text-slate-500 mt-1">{{ __('News, stories and guides from :store.', ['store' => $tenant->name]) }}</p>
    </div>

    @if($posts->isEmpty())
        <div class="bg-white border border-slate-100 rounded-3xl p-12 text-center text-sm text-slate-400">{{ __('No posts yet. Check back soon.') }}</div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($posts as $post)
                <article class="bg-white border border-slate-100 rounded-3xl overflow-hidden shadow-sm flex flex-col group" data-post-slug="{{ $post->slug }}">
                    <a href="{{ route('storefront.blog.show', $post->slug) }}" class="block aspect-[16/9] bg-slate-100 overflow-hidden">
                        @if($post->featured_image)
                            <img src="{{ $post->featured_image }}" alt="" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        @endif
                    </a>
                    <div class="p-5 flex flex-col gap-2 flex-1">
                        <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">
                            <time datetime="{{ $post->published_at?->toIso8601String() }}">{{ $post->published_at ? \App\Support\StoreTime::shown($post->published_at, 'j M Y') : '' }}</time>
                            @if($post->authorName()) · {{ $post->authorName() }} @endif
                        </p>
                        <h2 class="text-lg font-extrabold text-slate-900 leading-snug">
                            <a href="{{ route('storefront.blog.show', $post->slug) }}" class="hover:text-accent">{{ $post->title }}</a>
                        </h2>
                        <p class="text-sm text-slate-500 leading-relaxed">{{ $post->excerptText() }}</p>
                        <a href="{{ route('storefront.blog.show', $post->slug) }}" class="mt-auto pt-2 text-xs font-bold text-accent hover:underline">{{ __('Read more →') }}</a>
                    </div>
                </article>
            @endforeach
        </div>
        {{ $posts->links() }}
    @endif
</div>
@endsection
