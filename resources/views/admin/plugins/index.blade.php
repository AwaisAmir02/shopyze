@extends('layouts.admin')

@section('title', 'Plugins')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Plugins</h1>
        <p class="text-sm text-slate-500">Set what each paid plugin costs. A store buys it once. Until a paid plugin is for sale, only stores that already own it can see it.</p>
    </div>

    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm divide-y divide-slate-100">
        @foreach($plugins as $key => $plugin)
            @php $listing = $listings[$key] ?? null; @endphp
            <div class="p-6 flex flex-col lg:flex-row lg:items-center gap-4">
                <div class="flex-1 min-w-0">
                    <h2 class="font-bold text-slate-900 flex items-center gap-2">
                        {{ $plugin->name() }}
                        @if(! $listing)
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-semibold">Free</span>
                        @elseif($listing->is_for_sale)
                            <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-semibold">For sale</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[11px] font-semibold">Not for sale</span>
                        @endif
                    </h2>
                    <p class="text-sm text-slate-500 mt-1">{{ $plugin->description() }}</p>
                </div>

                @if($listing)
                    @include('admin.partials.price-form', ['action' => route('admin.plugins.update', $key), 'name' => $plugin->name(), 'failed' => $errors->getBag($key)])
                @else
                    <p class="text-sm text-slate-500">Always free for every store.</p>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection
