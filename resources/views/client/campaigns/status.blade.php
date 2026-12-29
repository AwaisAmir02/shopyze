{{-- What became of $campaign. --}}
@if(! $campaign->isSent())
    <span class="inline-block px-2.5 py-0.5 text-xs font-semibold rounded-full border bg-surface text-ink border-line">Draft</span>
@elseif($campaign->finished_at)
    <span class="inline-block px-2.5 py-0.5 text-xs font-semibold rounded-full border bg-emerald-50 text-emerald-800 border-emerald-100">Sent to {{ number_format($campaign->sent_count) }} {{ Str::plural('customer', $campaign->sent_count) }}</span>
@else
    <span class="inline-block px-2.5 py-0.5 text-xs font-semibold rounded-full border bg-amber-50 text-amber-800 border-amber-100">Sending… {{ $campaign->sent_count ? number_format($campaign->sent_count) . ' so far' : '' }}</span>
@endif
