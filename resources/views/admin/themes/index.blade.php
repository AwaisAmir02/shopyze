@extends('layouts.admin')

@section('title', 'Themes')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Themes</h1>
        <p class="text-sm text-slate-500">Set what each storefront theme costs. A theme that isn't for sale is free for every store. Stores already using a theme keep it for free when it goes on sale.</p>
    </div>

    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm divide-y divide-slate-100">
        @foreach($themes as $key => $theme)
            @php
                $listing = $listings[$key];
                $failed = $errors->getBag($key);
            @endphp
            <div class="p-6 flex flex-col lg:flex-row lg:items-center gap-4">
                <div class="flex-1 min-w-0">
                    <h2 class="font-bold text-slate-900 flex items-center gap-2">
                        {{ $theme->name }}
                        @if($listing->is_for_sale)
                            <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-semibold">For sale</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-semibold">Free</span>
                        @endif
                    </h2>
                    <p class="text-sm text-slate-500 mt-1">{{ $theme->description }}</p>
                </div>

                @if($sales->canSell($theme))
                    @include('admin.partials.price-form', ['action' => route('admin.themes.update', $key), 'name' => $theme->name])
                @else
                    <p class="text-sm text-slate-500">Always free: new stores start with it.</p>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection
