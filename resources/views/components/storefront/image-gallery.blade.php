@props(['title' => null, 'subtitle' => null, 'images' => []])

@if(count($images) > 0)
<div class="space-y-6">
    @if($title || $subtitle)
        <div class="text-center space-y-1">
            @if($title)<h3 class="text-lg font-extrabold text-slate-900 tracking-tight">{{ $title }}</h3>@endif
            @if($subtitle)<p class="text-xs text-slate-400">{{ $subtitle }}</p>@endif
        </div>
    @endif

    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
        @foreach($images as $img)
            @if(!empty($img['image_url']))
                <div class="relative aspect-square rounded-2xl overflow-hidden bg-slate-100 group">
                    <img src="{{ $img['image_url'] }}" alt="{{ $img['caption'] ?? '' }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    @if(!empty($img['caption']))
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/70 to-transparent p-3">
                            <span class="text-white text-[11px] font-semibold truncate block">{{ $img['caption'] }}</span>
                        </div>
                    @endif
                </div>
            @endif
        @endforeach
    </div>
</div>
@endif
