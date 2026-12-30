{{-- $name, $label, $rows [id => text], $ticked ids. Needs resources/js/form-options.js for the search box. --}}
<div data-check-list role="group" aria-label="{{ $label }}" class="border border-line rounded-xl overflow-hidden">
    <div class="flex items-center gap-3 p-3 bg-surface border-b border-line">
        <input type="search" data-check-find aria-label="Find in {{ strtolower($label) }}" placeholder="Find…" class="flex-1 min-w-0 px-3 py-1.5 border border-field rounded-lg text-sm bg-white">
        <span class="text-xs text-muted whitespace-nowrap"><span data-check-count>{{ count($ticked) }}</span> ticked</span>
    </div>
    <div class="max-h-60 overflow-y-auto divide-y divide-line">
        @forelse($rows as $id => $text)
            <label class="flex items-center gap-3 px-4 py-2 text-sm text-ink hover:bg-surface cursor-pointer [&[hidden]]:hidden">
                <input type="checkbox" name="{{ $name }}[]" value="{{ $id }}" @checked(in_array((string) $id, array_map('strval', $ticked), true)) class="h-4 w-4 accent-ink">
                <span class="min-w-0 break-words">{{ $text }}</span>
            </label>
        @empty
            <p class="px-4 py-6 text-center text-sm text-muted">Nothing here yet.</p>
        @endforelse
    </div>
</div>
