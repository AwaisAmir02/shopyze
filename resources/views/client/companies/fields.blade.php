@php $input = 'mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm font-normal text-ink bg-white'; @endphp
<label class="block text-sm font-semibold text-ink">Name <input name="name" required maxlength="255" value="{{ old('payment_terms') !== null ? old('name') : $company?->name }}" class="{{ $input }}"></label>
<label class="block text-sm font-semibold text-ink">Payment terms
    <select name="payment_terms" class="{{ $input }}">
        @foreach(\App\Models\Company::TERMS as $days => $label)
            <option value="{{ $days }}" @selected((int) old('payment_terms', $company->payment_terms ?? 0) === $days)>{{ $label }}{{ $days ? ": pay the invoice within {$days} days" : '' }}</option>
        @endforeach
    </select>
</label>
<label class="block text-sm font-semibold text-ink">Note <textarea name="note" rows="3" maxlength="5000" placeholder="Only you and your staff see this" class="{{ $input }}">{{ old('note', $company?->note) }}</textarea></label>
