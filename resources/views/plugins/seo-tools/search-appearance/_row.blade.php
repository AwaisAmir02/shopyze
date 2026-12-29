{{-- One page in the list. Params: $type, $subject, $name, $meta (SeoMeta or null). --}}
<li class="px-6 py-4 flex flex-wrap items-center gap-3">
    <div class="flex-1 min-w-48">
        <p class="text-sm font-semibold text-slate-900 break-words">{{ $name }}</p>
        <p class="text-xs text-slate-400 font-mono break-all">{{ \App\Plugins\SeoTools\SearchAppearance::path($subject) }}</p>
    </div>
    @foreach(['title' => 'Title', 'description' => 'Description', 'image' => 'Share image'] as $field => $label)
        @if($meta?->$field)
            <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-xs font-semibold">{{ $label }}</span>
        @endif
    @endforeach
    @if($meta?->noindex)
        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 text-xs font-semibold">Hidden from search</span>
    @endif
    <a href="{{ route('client.plugins.seo-tools.search-appearance.edit', [$type, $subject->getKey()]) }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg" aria-label="Edit {{ $name }}">Edit</a>
</li>
