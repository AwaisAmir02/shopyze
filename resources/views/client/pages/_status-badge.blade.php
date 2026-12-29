@if($page->isPublished())
    <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Published</span>
@else
    <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-surface text-muted border border-line">Draft</span>
@endif
