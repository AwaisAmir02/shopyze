@extends('layouts.client')

@section('title', 'SEO checkup')

@php
    $checks = [
        'links' => ['Links that lead nowhere', 'Links in your menu, page sections and blog posts to a page of your store that doesn\'t exist or isn\'t published. Correct the link or add a redirect.', 'Every link to your own pages works.'],
        'descriptions' => ['Missing descriptions', 'Nobody has written a description for these pages, so search results show an automatic one or a piece of the page.', 'Every page has a description.'],
        'titles' => ['Long titles', 'Search results usually cut a title after about ' . \App\Plugins\SeoTools\Checkup::TITLE_LENGTH . ' letters. Put the important words first, or make it shorter.', 'Every title should fit.'],
        'images' => ['No picture when shared', 'These pages have no picture to show when someone shares their link. A default share image in Settings covers them all at once.', 'Every page has a picture to show when shared.'],
        'alts' => ['Images without a description', 'A short description tells search engines, and people who can\'t see the image, what it shows. In a gallery the caption does this.', 'Every image in your page sections has a description.'],
    ];
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">SEO checkup</h1>
        <p class="text-sm text-slate-500">What you can improve on your store right now, checked each time you open this screen. Drafts and pages you hid from search are left out, and links to other websites are not checked.</p>
    </div>
    @include('client.plugins._tabs')

    @foreach($checks as $key => [$label, $why, $fine])
        @php $list = $findings[$key]; @endphp
        <section class="bg-white border border-slate-100 rounded-2xl shadow-sm">
            <div class="px-6 py-4">
                <div class="flex items-center gap-3">
                    <h2 class="flex-1 text-base font-bold text-slate-900">{{ $label }}</h2>
                    @if($list)
                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 text-xs font-semibold">{{ number_format(count($list)) }} to fix</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold">All good</span>
                    @endif
                </div>
                <p class="text-sm text-slate-500">{{ $list ? $why : $fine }}</p>
            </div>
            @if($list)
                <ul class="divide-y divide-slate-100 border-t border-slate-100">
                    @foreach(array_slice($list, 0, $shown) as $finding)
                        <li class="px-6 py-3 flex flex-wrap items-center gap-3">
                            <p class="flex-1 min-w-48 text-sm font-semibold text-slate-900 break-words">{{ $finding['name'] }}@if($finding['note']) <span class="font-normal text-slate-500 break-all">{{ $finding['note'] }}</span>@endif</p>
                            <a href="{{ $finding['url'] }}" aria-label="Fix {{ $finding['name'] }}: {{ strtolower($label) }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">Fix</a>
                        </li>
                    @endforeach
                    @if(count($list) > $shown)
                        <li class="px-6 py-3 text-sm text-slate-500">And {{ number_format(count($list) - $shown) }} more. They show up here as you fix the ones above.</li>
                    @endif
                </ul>
            @endif
        </section>
    @endforeach
</div>
@endsection
