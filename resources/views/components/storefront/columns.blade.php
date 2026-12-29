@props(['title' => null, 'subtitle' => null, 'columns' => []])

{{-- Columns with small blocks inside (App\Services\Builder\Blocks\ColumnsBlock). Below each other on phones. --}}
<section class="space-y-6" data-section="columns">
    @if($title || $subtitle)
        <div>
            @if($title)<h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">{{ $title }}</h2>@endif
            @if($subtitle)<p class="text-sm text-slate-500 font-medium mt-1">{{ $subtitle }}</p>@endif
        </div>
    @endif
    <div class="grid gap-8 {{ [1 => '', 2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3', 4 => 'sm:grid-cols-2 lg:grid-cols-4'][count($columns)] ?? '' }}">
        @foreach($columns as $column)
            <div class="space-y-4 min-w-0">
                @foreach($column['items'] as $item)
                    @if($item['kind'] === 'heading')
                        <h3 class="text-lg font-extrabold text-slate-900 tracking-tight">{{ $item['text'] }}</h3>
                    @elseif($item['kind'] === 'text')
                        <p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line break-words">{{ $item['text'] }}</p>
                    @elseif($item['kind'] === 'image')
                        <x-storefront.image :image_url="$item['image_url']" :alt="$item['alt']" :link_url="$item['url']" />
                    @elseif($item['url'] !== '')
                        <x-storefront.button :label="$item['text']" :url="$item['url']" />
                    @endif
                @endforeach
            </div>
        @endforeach
    </div>
</section>
