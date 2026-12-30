@props(['title' => null, 'subtitle' => null, 'items' => []])

<section class="space-y-6" data-section="category-grid">
    <x-storefront.heading :title="$title" :subtitle="$subtitle" />
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-5">
        @foreach($items as ['category' => $category, 'count' => $count])
            <a href="{{ $category->url() }}" class="group block rounded-2xl overflow-hidden bg-white border border-slate-100 shadow-sm">
                <span class="flex items-center justify-center aspect-[4/3] bg-slate-100 overflow-hidden">
                    @if($category->image_path)
                        <img src="{{ $category->image_path }}" alt="" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    @else
                        <svg class="w-10 h-10 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                    @endif
                </span>
                <span class="block p-4">
                    <span class="block font-bold text-sm text-slate-900 group-hover:text-accent">{{ $category->name }}</span>
                    @if($count !== null)<span class="block text-xs text-slate-500 mt-0.5">{{ trans_choice(':count product|:count products', $count) }}</span>@endif
                </span>
            </a>
        @endforeach
    </div>
</section>
