{{-- Things to compare, each with a bar: $title, $hint, $empty, $rows [['label', 'share' (0–100), 'value', 'note', 'href'?], ...] --}}
<section class="bg-white border border-line rounded-2xl p-6 min-w-0">
    <h2 class="text-lg font-bold text-ink">{{ $title }}</h2>
    <p class="text-xs text-muted mb-4">{{ $hint }}</p>
    <ul class="space-y-4">
        @forelse($rows as $row)
            <li>
                <div class="flex items-baseline gap-3 text-sm">
                    @if($row['href'] ?? null)
                        <a href="{{ $row['href'] }}" class="flex-1 min-w-0 truncate font-semibold text-ink hover:text-accent-text">{{ $row['label'] }}</a>
                    @else
                        <span class="flex-1 min-w-0 truncate font-semibold text-ink">{{ $row['label'] }}</span>
                    @endif
                    <span class="text-xs text-muted whitespace-nowrap">{{ $row['note'] }}</span>
                    <span class="font-bold text-ink whitespace-nowrap tabular-nums">{{ $row['value'] }}</span>
                </div>
                <div class="mt-1.5 h-2 bg-surface rounded-full overflow-hidden" aria-hidden="true">
                    <div class="h-full bg-accent-deep rounded-full" style="width: {{ round(max(0, min(100, $row['share'])), 1) }}%"></div>
                </div>
            </li>
        @empty
            <li class="py-6 text-center text-sm text-muted">{{ $empty }}</li>
        @endforelse
    </ul>
</section>
