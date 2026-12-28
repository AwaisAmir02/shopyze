@extends('layouts.admin')

@section('title', 'Themes')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Themes</h1>
        <p class="text-sm text-slate-500">Set what each storefront theme costs. A theme that isn't for sale is free for every store. Stores already using a theme keep it for free when it goes on sale.</p>
    </div>
    @include('admin.themes.tabs')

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
                    <form action="{{ route('admin.themes.update', $key) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="flex flex-wrap items-center gap-4">
                            <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                                {{ $listing->currency }}
                                <input type="number" name="price" min="0" max="99999999.99" step="0.01" required aria-label="Price of {{ $theme->name }}"
                                    value="{{ $failed->any() ? old('price') : $listing->price }}"
                                    class="w-32 px-3 py-2 border {{ $failed->any() ? 'border-rose-400' : 'border-slate-200' }} rounded-lg text-sm font-normal focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </label>
                            <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                                <input type="hidden" name="is_for_sale" value="0">
                                <input type="checkbox" name="is_for_sale" value="1" @checked($failed->any() ? old('is_for_sale') : $listing->is_for_sale) class="w-4 h-4 accent-indigo-600">
                                For sale
                            </label>
                            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg transition-colors">Save</button>
                        </div>
                        @foreach($failed->all() as $error)
                            <p class="text-xs font-medium text-rose-600 mt-2">{{ $error }}</p>
                        @endforeach
                    </form>
                @else
                    <p class="text-sm text-slate-500">Always free: new stores start with it.</p>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection
