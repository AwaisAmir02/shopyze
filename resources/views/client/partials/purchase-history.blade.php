{{-- What the store bought of one kind of product. Needs $purchases, $product (the column's heading) and $names (product key => name). --}}
@if($purchases->isNotEmpty())
    <section class="bg-white border border-slate-100 rounded-2xl shadow-sm p-6 space-y-4">
        <h2 class="font-bold text-slate-900">Purchase history</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 whitespace-nowrap">
                <thead class="text-xs text-slate-500 uppercase tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3 pr-6 font-semibold">{{ $product }}</th>
                        <th class="py-3 pr-6 font-semibold">Date</th>
                        <th class="py-3 pr-6 font-semibold">Price</th>
                        <th class="py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($purchases as $purchase)
                        <tr>
                            <td class="py-3 pr-6 font-semibold text-slate-900">{{ $names[$purchase->product_key] ?? $purchase->product_key }}</td>
                            <td class="py-3 pr-6">{{ $purchase->created_at->format('M d, Y H:i') }}</td>
                            <td class="py-3 pr-6">{{ $purchase->isFree() ? 'Free' : $purchase->formattedPrice() }}</td>
                            <td class="py-3">
                                @include('partials.purchase-status')
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
