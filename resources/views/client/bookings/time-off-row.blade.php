<div data-row class="flex flex-wrap items-center gap-3 text-sm text-muted">
    <input type="date" name="rows[{{ $i }}][from]" required aria-label="First day off" value="{{ $row['from'] ?? '' }}" class="px-2 py-1.5 border border-field rounded-lg text-sm bg-white">
    –
    <input type="date" name="rows[{{ $i }}][to]" required aria-label="Last day off" value="{{ $row['to'] ?? '' }}" class="px-2 py-1.5 border border-field rounded-lg text-sm bg-white">
    <button type="button" data-rows-remove class="text-xs font-semibold text-rose-700 hover:text-rose-900">Remove</button>
</div>
