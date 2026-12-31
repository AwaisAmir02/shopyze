{{-- $products and $categories that match $text, under the search box. --}}
@if($categories->isNotEmpty())
    <section class="py-2">
        <h2 class="px-4 py-1 text-xs font-bold text-slate-500">{{ __('Categories') }}</h2>
        @foreach($categories as $category)
            <a href="{{ $category->url() }}" class="block px-4 py-2 text-sm font-semibold text-slate-800 truncate hover:bg-slate-50 focus:bg-slate-50 focus:outline-none">{{ $category->name }}@if($category->parent) <span class="text-xs font-normal text-slate-500">{{ $category->parent->name }}</span>@endif</a>
        @endforeach
    </section>
@endif
@if($products->isNotEmpty())
    <section class="py-2">
        <h2 class="px-4 py-1 text-xs font-bold text-slate-500">{{ __('Products') }}</h2>
        @foreach($products as $product)
            <a href="{{ route('storefront.catalog.show', $product->slug) }}" class="flex items-center gap-3 px-4 py-2 hover:bg-slate-50 focus:bg-slate-50 focus:outline-none">
                @if($image = $product->images->first())
                    <img src="{{ $image->path }}" alt="" class="w-10 h-10 shrink-0 rounded-lg object-cover border border-slate-100">
                @else
                    <span class="w-10 h-10 shrink-0 rounded-lg bg-slate-100"></span>
                @endif
                <span class="min-w-0 flex-1 text-sm font-semibold text-slate-800 truncate">{{ $product->name }}</span>
                <span class="shrink-0 text-sm font-bold text-slate-900">@price($product->price)</span>
            </a>
        @endforeach
        <a href="{{ route('storefront.catalog.index', ['search' => $text]) }}" class="block px-4 py-2 text-sm font-bold text-accent hover:bg-slate-50 focus:bg-slate-50 focus:outline-none">{{ __('See all results') }}</a>
    </section>
@elseif($categories->isEmpty())
    <p class="px-4 py-6 text-sm text-slate-500 text-center break-words">{{ __('Nothing found for ":words".', ['words' => $text]) }}</p>
@endif
