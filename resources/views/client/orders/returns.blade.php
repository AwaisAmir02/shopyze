{{-- The returns of $order, and opening a new one. --}}
@php
    $left = $order->returnable();
    $canOpen = $order->status !== 'cancelled' && array_sum($left) > 0;
    $colors = ['requested' => 'bg-amber-50 text-amber-800 border-amber-100', 'approved' => 'bg-sky-50 text-sky-800 border-sky-100', 'rejected' => 'bg-rose-50 text-rose-800 border-rose-100', 'refunded' => 'bg-emerald-50 text-emerald-800 border-emerald-100'];
    $field = 'mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white';
@endphp
@if($order->returns->isNotEmpty() || $canOpen)
<div class="bg-white border border-line rounded-2xl p-6 space-y-4">
    <h2 class="font-bold text-ink">Returns</h2>
    @if($errors->hasAny('items', 'reason', 'refund_amount', 'note'))
        @include('client.partials.form-errors')
    @endif

    @foreach($order->returns as $return)
        <section class="border border-line rounded-xl p-4 space-y-3 text-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs text-muted">Asked by {{ $return->requested_by === 'customer' ? 'the customer' : 'you' }} on {{ \App\Support\StoreTime::format($return->created_at, null, 'M d, Y H:i') }}</p>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full border {{ $colors[$return->status] }}">{{ ucfirst($return->status) }}{{ $return->refund_amount > 0 ? ' ' . $order->money($return->refund_amount) : '' }}</span>
            </div>
            <ul class="text-ink font-semibold">
                @foreach($return->lines() as $line)<li>{{ $line['qty'] }} × {{ $line['item']->label() }}</li>@endforeach
            </ul>
            <p class="text-muted break-words">“{{ $return->reason }}”</p>
            @if($return->note)<p class="text-muted break-words">Your answer: {{ $return->note }}</p>@endif

            @if($return->status === 'requested')
                <form action="{{ route('client.orders.returns.answer', $return) }}" method="POST" class="space-y-3 pt-3 border-t border-line">
                    @csrf
                    @method('PATCH')
                    <label class="block text-xs font-semibold text-muted">Your answer to the customer (optional)
                        <textarea name="note" rows="2" maxlength="1000" placeholder="e.g. where to send the goods, or why not" class="{{ $field }} font-normal text-ink"></textarea>
                    </label>
                    <div class="flex gap-2">
                        <button type="submit" name="answer" value="approve" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-lg">Approve</button>
                        <button type="submit" name="answer" value="reject" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Reject</button>
                    </div>
                </form>
            @elseif($return->status === 'approved')
                <form action="{{ route('client.orders.returns.refund', $return) }}" method="POST" class="space-y-3 pt-3 border-t border-line">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="refund-{{ $return->id }}" class="block text-xs font-semibold text-muted">Refund ({{ \App\Support\Currency::symbol($order->currency_code) }})</label>
                        <input type="number" id="refund-{{ $return->id }}" name="refund_amount" required min="0" max="{{ $order->refundable() }}" step="0.01" value="{{ number_format(\App\Services\Orders\Returns::worth($return), 2, '.', '') }}" class="{{ $field }} max-w-48">
                        <p class="mt-1 text-xs text-muted">
                            @if($order->refundable() <= 0)
                                Nothing was paid for this order, so there is nothing to give back.
                            @else
                                At most {{ $order->money($order->refundable()) }}. Suggested: these items with their tax, without delivery.
                                @if($order->gift_card_amount > $order->gift_card_refunded) What is more than the {{ $order->money($order->refundableCash()) }} taken in cash goes back on the gift card.@endif
                            @endif
                        </p>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-ink"><input type="checkbox" name="restock" value="1" checked class="h-4 w-4 accent-ink"> Put the items back in stock</label>
                    <button type="submit" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-lg">{{ $order->refundable() > 0 ? 'Mark as refunded' : 'Complete the return' }}</button>
                    @if(\App\Services\Orders\OnlinePayments::refundable($order))
                        <label class="flex items-center gap-2 text-sm text-ink"><input type="checkbox" name="by_hand" value="1" class="h-4 w-4 accent-ink"> I already gave the money back myself</label>
                        <p class="text-xs text-muted">This order was paid online: Safepay sends the money back to the customer, unless you tick this.</p>
                    @else
                    <p class="text-xs text-muted">Hand the money back yourself; this writes it down and takes it off your revenue.</p>
                    @endif
                </form>
            @endif
        </section>
    @endforeach

    @if($canOpen)
        <details @if($errors->hasAny('items', 'reason')) open @endif>
            <summary class="cursor-pointer text-sm font-semibold text-accent-text hover:text-ink">Request a return</summary>
            <form action="{{ route('client.orders.returns.store', $order) }}" method="POST" class="mt-4 space-y-3">
                @csrf
                @foreach($order->items as $item)
                    @continue($left[$item->id] < 1)
                    <label class="flex items-center gap-3 text-sm text-ink">
                        <input type="number" name="items[{{ $item->id }}]" min="0" max="{{ $left[$item->id] }}" value="{{ old("items.{$item->id}", 0) }}" class="w-20 px-2 py-1.5 border border-field rounded-lg text-sm">
                        <span>of {{ $left[$item->id] }} × {{ $item->label() }}</span>
                    </label>
                @endforeach
                <label class="block text-xs font-semibold text-muted">Reason
                    <textarea name="reason" rows="2" required maxlength="1000" class="{{ $field }} font-normal text-ink">{{ old('reason') }}</textarea>
                </label>
                <button type="submit" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Open return</button>
            </form>
        </details>
    @endif
</div>
@endif
