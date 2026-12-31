@props(['title' => null, 'subtitle' => null, 'posts' => [], 'more' => true])

<section class="space-y-6" data-section="blog-posts">
    <x-storefront.heading :title="$title" :subtitle="$subtitle" />
    <div class="block-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($posts as $post)
            <article class="bg-white border border-slate-100 rounded-3xl overflow-hidden shadow-sm flex flex-col group" data-post-slug="{{ $post->slug }}">
                @if($post->featured_image)
                    <a href="{{ route('storefront.blog.show', $post->slug) }}" tabindex="-1" aria-hidden="true" class="block aspect-[16/9] bg-slate-100 overflow-hidden">
                        <img src="{{ $post->featured_image }}" alt="" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    </a>
                @endif
                <div class="p-5 flex flex-col gap-2 flex-1">
                    <p class="text-xs font-semibold text-slate-500"><time datetime="{{ $post->published_at?->toIso8601String() }}">{{ $post->published_at ? \App\Support\StoreTime::shown($post->published_at, 'j M Y') : '' }}</time></p>
                    <h3 class="text-lg font-extrabold text-slate-900 leading-snug"><a href="{{ route('storefront.blog.show', $post->slug) }}" class="hover:text-accent">{{ $post->title }}</a></h3>
                    <p class="text-sm text-slate-500 leading-relaxed">{{ $post->excerptText(140) }}</p>
                </div>
            </article>
        @endforeach
    </div>
    @if($more)
        <p><a href="{{ route('storefront.blog.index') }}" class="text-sm font-bold text-accent hover:underline">{{ __('All posts') }}</a></p>
    @endif
</section>
