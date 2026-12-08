@extends('layouts.client')

@section('title', 'Navigation')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Navigation</h1>
        <p class="text-sm text-slate-500">
            The links in your storefront header and its menu drawer. Drag rows or use the arrows to reorder (saved automatically);
            use the position menu on each row to put it in a dropdown. New categories, pages and products are <strong>not</strong> added here automatically.
        </p>
    </div>

    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">{{ $menu->name }}</h2>
            <a href="{{ route('storefront.catalog.index') }}" target="_blank" class="text-xs font-semibold text-slate-500 hover:text-indigo-600">View store ↗</a>
        </div>
        <div class="divide-y divide-slate-100" data-sortable data-reorder-url="{{ route('client.navigation.reorder') }}" id="menu-top-level">
            @forelse($items as $item)
                @include('client.navigation._row', ['item' => $item, 'isChild' => false])
            @empty
                <div class="p-10 text-center text-sm text-slate-400">Your menu is empty, so the storefront header shows no links. Add one below.</div>
            @endforelse
        </div>
    </div>

    <form action="{{ route('client.navigation.store') }}" method="POST" id="add-item" class="bg-white border border-slate-100 rounded-2xl shadow-sm p-6 space-y-5">
        @csrf
        <h2 class="text-base font-bold text-slate-900">Add menu item</h2>
        @include('client.partials.form-errors')
        @include('client.navigation._form', ['item' => new \App\Models\MenuItem()])
        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm">Add to Menu</button>
        </div>
    </form>
</div>
@endsection
