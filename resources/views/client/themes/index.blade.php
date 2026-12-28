@extends('layouts.client')

@section('title', 'Themes')

@section('content')
{{-- The theme cards and the full-screen preview (resources/js/themes.js). --}}
@foreach(collect($themes)->flatMap->fontUrls()->unique() as $url)
    <link href="{!! $url !!}" rel="stylesheet">
@endforeach
<div class="space-y-6">
    @if(session('info'))
        <p class="p-4 bg-amber-50 border-l-4 border-amber-500 rounded-md text-sm font-medium text-amber-800">{{ session('info') }}</p>
    @endif
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('client.appearance.edit') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">&larr; Store Appearance</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Themes</h1>
            <p class="text-sm text-slate-500">Change the look of your whole store. Your products, pages and sections stay as they are, and the colors you use now come back if you return to this theme.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
        @foreach($themes as $key => $storeTheme)
            @php
                $isCurrent = $key === $current->key;
                $listing = $isCurrent ? null : $locked[$key] ?? null;
            @endphp
            <div data-theme-card="{{ $key }}" class="bg-white border rounded-2xl shadow-sm overflow-hidden flex flex-col {{ $isCurrent ? 'border-indigo-500 ring-2 ring-indigo-100' : 'border-slate-100' }}">
                @include('client.themes.thumbnail')
                <div class="p-5 flex-1 flex flex-col gap-4">
                    <div class="flex-1">
                        <h2 class="font-bold text-slate-900 flex items-center gap-2">
                            {{ $storeTheme->theme->name }}
                            @if($isCurrent)
                                <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-semibold">In use</span>
                            @endif
                        </h2>
                        <p class="text-sm text-slate-500 mt-1">{{ $storeTheme->theme->description }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        {{-- Without JavaScript the link opens the homepage preview in a tab. --}}
                        <a href="{{ route('client.appearance.themes.preview', [$key, 'home']) }}" target="_blank" data-theme-preview="{{ $key }}" data-name="{{ $storeTheme->theme->name }}" @if($isCurrent || $listing) data-no-use @endif
                            class="flex-1 text-center px-4 py-2 text-sm font-semibold rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50">Preview</a>
                        @if($listing)
                            <form action="{{ route('client.appearance.themes.buy', $key) }}" method="POST" class="flex-1" data-theme-buy="{{ $key }}">
                                @csrf
                                <button type="submit" class="w-full px-4 py-2 text-sm font-semibold rounded-lg bg-slate-900 hover:bg-slate-700 text-white">Buy for {{ $listing->formattedPrice() }}</button>
                            </form>
                        @elseif(! $isCurrent)
                            <form action="{{ route('client.appearance.themes.update', $key) }}" method="POST" class="flex-1" data-theme-form="{{ $key }}">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="w-full px-4 py-2 text-sm font-semibold rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white">Use this theme</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if($purchases->isNotEmpty())
        <section class="bg-white border border-slate-100 rounded-2xl shadow-sm p-6 space-y-4">
            <h2 class="font-bold text-slate-900">Purchase history</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600 whitespace-nowrap">
                    <thead class="text-xs text-slate-500 uppercase tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="py-3 pr-6 font-semibold">Theme</th>
                            <th class="py-3 pr-6 font-semibold">Date</th>
                            <th class="py-3 pr-6 font-semibold">Price</th>
                            <th class="py-3 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($purchases as $purchase)
                            <tr>
                                <td class="py-3 pr-6 font-semibold text-slate-900">{{ isset($themes[$purchase->theme_key]) ? $themes[$purchase->theme_key]->theme->name : $purchase->theme_key }}</td>
                                <td class="py-3 pr-6">{{ $purchase->created_at->format('M d, Y H:i') }}</td>
                                <td class="py-3 pr-6">{{ $purchase->isFree() ? 'Free' : \App\Support\Currency::format($purchase->price_paid, $purchase->currency) }}</td>
                                <td class="py-3">
                                    <span @class(['px-2.5 py-0.5 text-xs font-semibold rounded-full',
                                        'bg-emerald-50 text-emerald-800' => $purchase->status->value === 'paid',
                                        'bg-amber-50 text-amber-800' => $purchase->status->value === 'pending',
                                        'bg-rose-50 text-rose-800' => $purchase->status->value === 'failed',
                                        'bg-slate-100 text-slate-700' => $purchase->status->value === 'refunded',
                                    ])>{{ $purchase->isFree() ? 'Yours' : ucfirst($purchase->status->value) }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>

<dialog id="theme-preview" aria-label="Theme preview" class="m-0 w-screen h-dvh max-w-none max-h-none bg-slate-100">
    <div class="h-full flex flex-col">
        <div class="shrink-0 bg-white border-b border-slate-200 px-4 py-2 flex flex-wrap items-center gap-x-4 gap-y-2">
            <p class="text-sm font-bold text-slate-900 mr-auto"><span data-preview-name></span> <span class="font-medium text-slate-500">preview. Only you can see this.</span></p>
            <div class="flex rounded-lg border border-slate-200 overflow-hidden text-xs font-semibold" role="group" aria-label="Page">
                @foreach($pages as $page => $label)
                    <button type="button" data-preview-page="{{ $page }}" aria-pressed="false" class="px-3 py-1.5 aria-pressed:bg-slate-900 aria-pressed:text-white">{{ $label }}</button>
                @endforeach
            </div>
            <div class="hidden lg:flex rounded-lg border border-slate-200 overflow-hidden text-xs font-semibold" role="group" aria-label="Preview size">
                <button type="button" data-preview-device="desktop" aria-pressed="true" class="px-3 py-1.5 aria-pressed:bg-slate-900 aria-pressed:text-white">Desktop</button>
                <button type="button" data-preview-device="mobile" aria-pressed="false" class="px-3 py-1.5 aria-pressed:bg-slate-900 aria-pressed:text-white">Mobile</button>
            </div>
            <button type="button" data-preview-close class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-200 hover:bg-slate-50">Close</button>
            <button type="button" data-preview-use class="px-4 py-1.5 text-xs font-bold rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white">Use this theme</button>
        </div>
        <div class="flex-1 min-h-0 flex justify-center">
            <iframe data-preview-frame title="Store preview" class="w-full h-full bg-white"></iframe>
        </div>
    </div>
</dialog>
@vite('resources/js/themes.js')
@endsection
