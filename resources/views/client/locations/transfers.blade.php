@if($transfers->isNotEmpty())
    <div class="bg-white border border-line rounded-2xl p-6">
        <h2 class="font-bold text-ink">Latest transfers</h2>
        <ul class="mt-3 divide-y divide-line text-sm">
            @foreach($transfers as $transfer)
                <li class="py-2.5">
                    <span class="font-semibold text-ink">{{ $transfer->qty }} × {{ $transfer->item }}</span>
                    <span class="text-muted">from {{ $transfer->from_name }} to {{ $transfer->to_name }}</span>
                    <span class="block text-xs text-muted">{{ $transfer->created_at->format('M d, Y H:i') }} · {{ $transfer->by_name }}{{ $transfer->note ? " · {$transfer->note}" : '' }}</span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
