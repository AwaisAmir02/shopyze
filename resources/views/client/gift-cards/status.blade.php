@php
    [$label, $colors] = match (true) {
        ! $card->is_active => ['Off', 'bg-surface text-ink border-line'],
        $card->hasExpired() => ['Expired', 'bg-rose-50 text-rose-800 border-rose-100'],
        $card->remaining_balance <= 0 => ['Used up', 'bg-amber-50 text-amber-800 border-amber-100'],
        default => ['Active', 'bg-emerald-50 text-emerald-800 border-emerald-100'],
    };
@endphp
<span class="inline-block whitespace-nowrap px-2.5 py-0.5 text-xs font-semibold rounded-full border {{ $colors }}">{{ $label }}</span>
