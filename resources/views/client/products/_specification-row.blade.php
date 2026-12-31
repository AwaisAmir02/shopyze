<div data-row class="flex items-start gap-2">
    <input type="text" name="specifications[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}" maxlength="100" placeholder="Voltage" aria-label="Name" class="w-2/5 min-w-0 px-3.5 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
    <input type="text" name="specifications[{{ $i }}][value]" value="{{ $row['value'] ?? '' }}" maxlength="500" placeholder="12 V" aria-label="Value" class="flex-1 min-w-0 px-3.5 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
    <button type="button" data-rows-remove aria-label="Remove" class="shrink-0 p-2.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
</div>
