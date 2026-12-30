@props(['tenant'])

@if($tenant->seo_heading || $tenant->seo_body)
<div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-10 space-y-4">
    @if($tenant->seo_heading)
        <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">{{ $tenant->seo_heading }}</h2>
    @endif
    @if($tenant->seo_subheading)
        <p class="text-sm text-slate-500 font-medium">{{ $tenant->seo_subheading }}</p>
    @endif
    @if($tenant->seo_body)
        @php $uid = 'seo-body-' . uniqid(); @endphp
        <div id="{{ $uid }}" class="prose prose-sm max-w-none text-slate-600 leading-relaxed {{ $tenant->seo_cta_enabled ? 'max-h-24 overflow-hidden relative' : '' }}">
            {!! nl2br(e($tenant->seo_body)) !!}
        </div>
        @if($tenant->seo_cta_enabled)
            <button type="button" onclick="const el = document.getElementById('{{ $uid }}'); el.classList.toggle('max-h-24'); el.classList.toggle('overflow-hidden'); this.textContent = el.classList.contains('max-h-24') ? '{{ __('Read More') }}' : '{{ __('Read Less') }}';"
                class="text-xs font-bold text-accent hover:underline">
                {{ __('Read More') }}
            </button>
        @endif
    @endif
</div>
@endif
