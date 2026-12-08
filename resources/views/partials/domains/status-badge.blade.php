{{-- Status pill for a Domain row. Expects $domain. --}}
@if($domain->isVerified())
    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-100 px-2 py-0.5 rounded-full">
        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Verified
    </span>
@else
    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-700 bg-amber-50 border border-amber-100 px-2 py-0.5 rounded-full">
        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Pending verification
    </span>
@endif
