@extends('layouts.storefront')

@section('title', $page->seoTitle())
@if($description = $page->seoDescription())
    @section('meta_description', $description)
@endif
@if($isPreview)
    @push('head')
        <meta name="robots" content="noindex">
    @endpush
@endif

@php
    $heroSection = collect($resolvedSections)->firstWhere('type', 'hero_slider');
    $contactLine = collect([
        $tenant->contact_email ? '<a href="mailto:' . e($tenant->contact_email) . '" class="text-indigo-600 font-semibold hover:underline">' . e($tenant->contact_email) . '</a>' : null,
        $tenant->contact_phone ? e($tenant->contact_phone) : null,
    ])->filter()->implode(' · ');
@endphp

@section('hero')
    @if($heroSection)
        <x-storefront.hero-slider :title="$heroSection['title']" :subtitle="$heroSection['subtitle']" :slides="$heroSection['data']['slides']" />
    @endif
@endsection

@section('content')
@php($fullWidth = $page->layout === \App\Models\Page::LAYOUT_FULL)
<div class="space-y-10" data-page-layout="{{ $fullWidth ? 'full' : 'standard' }}">
    @if($isPreview)
        <div class="{{ $fullWidth ? '' : 'max-w-3xl mx-auto' }} p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold text-center">
            Draft preview: only you can see this page. Publish it to make it visible to customers.
        </div>
    @endif

    {{-- Standard: a narrow white reading card. Full: the homepage's container width, sections on the page background. --}}
    <article class="{{ $fullWidth ? 'w-full space-y-12' : 'max-w-3xl mx-auto bg-white border border-slate-100 rounded-3xl p-8 sm:p-10 shadow-sm space-y-8' }}">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">{{ $page->title }}</h1>

        @include('storefront.sections.list', ['sections' => $resolvedSections])

        <div class="pt-4 border-t border-slate-100 text-xs text-slate-500">
            Questions? Contact {{ $tenant->name }}
            @if($contactLine)
                : {!! $contactLine !!}
            @endif
            @if($tenant->footer_address)
                <span class="block mt-1">{{ $tenant->footer_address }}</span>
            @endif
        </div>
    </article>
</div>
@endsection
