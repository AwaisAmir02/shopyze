@forelse($groups as $group)
    <section class="py-2">
        <h2 class="px-4 py-1 text-xs font-bold text-muted">{{ $group['title'] }}</h2>
        @foreach($group['lines'] as [$url, $name, $about])
            <a href="{{ $url }}" class="block px-4 py-2 hover:bg-surface focus:bg-surface focus:outline-none">
                <span class="block text-sm font-semibold text-ink truncate">{{ $name }}</span>
                @if($about)<span class="block text-xs text-muted truncate">{{ $about }}</span>@endif
            </a>
        @endforeach
        @if($group['more'])
            <a href="{{ $group['more'] }}" class="block px-4 py-2 text-xs font-semibold text-accent-text hover:bg-surface focus:bg-surface focus:outline-none">All matching {{ strtolower($group['title']) }}</a>
        @endif
    </section>
@empty
    <p class="px-4 py-6 text-sm text-muted text-center">{{ mb_strlen($text) < 2 ? 'Type at least 2 letters or numbers.' : "Nothing found for “{$text}”." }}</p>
@endforelse
