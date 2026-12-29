<div data-row class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end p-4 bg-surface border border-line rounded-xl">
    <div><label class="block text-xs font-semibold text-muted">Country code (2 letters) <input type="text" name="rows[{{ $i }}][country_code]" required minlength="2" maxlength="2" value="{{ $row['country_code'] ?? '' }}" placeholder="PK" class="mt-1 w-full px-3 py-1.5 border border-field rounded-lg text-xs font-normal text-ink bg-white uppercase"></label></div>
    <div class="flex items-end gap-2">
        <label class="flex-1 min-w-0 block text-xs font-semibold text-muted">Rate (%) <input type="number" step="0.01" min="0" max="100" name="rows[{{ $i }}][rate_percentage]" required value="{{ $row['rate_percentage'] ?? '' }}" placeholder="5.00" class="mt-1 w-full px-3 py-1.5 border border-field rounded-lg text-xs font-normal text-ink bg-white"></label>
        <button type="button" data-rows-remove aria-label="Remove" class="px-2 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg></button>
    </div>
</div>
