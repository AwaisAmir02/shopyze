{{-- The badge of a $purchase's status, on the super admin's and the store's screens --}}
<span @class(['px-2.5 py-0.5 text-xs font-semibold rounded-full',
    'bg-emerald-50 text-emerald-800' => $purchase->status->value === 'paid',
    'bg-amber-50 text-amber-800' => $purchase->status->value === 'pending',
    'bg-rose-50 text-rose-800' => $purchase->status->value === 'failed',
    'bg-slate-100 text-slate-700' => $purchase->status->value === 'refunded',
])>{{ $purchase->isFree() ? 'Free' : ucfirst($purchase->status->value) }}</span>
