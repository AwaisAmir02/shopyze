{{-- What the order costs while it is written: $rows [key of CartTotals => label]. Filled by resources/js/order-form.js. --}}
<dl class="space-y-2 text-sm text-muted" aria-live="polite">
    @foreach($rows as $key => $label)
        <div class="flex justify-between {{ $loop->last ? 'border-t border-line pt-3 text-base font-bold text-ink' : '' }}">
            <dt>{{ $label }}</dt>
            <dd data-total="{{ $key }}" class="text-ink">—</dd>
        </div>
    @endforeach
</dl>
