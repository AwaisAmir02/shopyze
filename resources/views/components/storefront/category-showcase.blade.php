@props(['title' => null, 'subtitle' => null, 'items' => []])

@if(count($items) > 0)
<div class="space-y-6">
    @if($title || $subtitle)
        <div class="flex items-baseline justify-between border-b border-slate-100 pb-3">
            <div>
                @if($title)<h3 class="text-lg font-extrabold text-slate-900 tracking-tight">{{ $title }}</h3>@endif
                @if($subtitle)<p class="text-xs text-slate-400 mt-1">{{ $subtitle }}</p>@endif
            </div>
        </div>
    @endif

    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-5">
        @foreach($items as $item)
            @php $category = $item['category'] ?? null; @endphp
            @if($category)
                <a href="{{ route('storefront.catalog.index', ['category' => $category->id]) }}" class="group relative rounded-2xl overflow-hidden aspect-square bg-slate-100 shadow-sm block">
                    @php $image = $item['image'] ?: $category->image_path; @endphp
                    @if($image)
                        <img src="{{ $image }}" alt="{{ $item['label'] ?: $category->name }}" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                    @else
                        <div class="w-full h-full flex items-center justify-center bg-brand-primary/10" style="background-color: color-mix(in srgb, var(--brand-primary) 12%, transparent);">
                            <svg class="w-10 h-10 text-brand-primary" style="color: var(--brand-primary);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                        </div>
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/70 via-slate-950/10 to-transparent"></div>
                    <span class="absolute bottom-3 left-3 right-3 text-white font-bold text-sm truncate">{{ $item['label'] ?: $category->name }}</span>
                </a>
            @endif
        @endforeach
    </div>
</div>
@endif
